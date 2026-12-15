<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\AssessmentType;
use App\Enums\UserRole;
use App\Models\SchoolClass;
use App\Models\User;
use App\Services\Concerns\EnsuresTenantAccess;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReportService
{
    use EnsuresTenantAccess;

    /**
     * Assessment types in report order (the class position is exam-based).
     *
     * @var list<AssessmentType>
     */
    private const ASSESSMENT_TYPE_ORDER = [
        AssessmentType::EXAM,
        AssessmentType::TEST,
        AssessmentType::QUIZ,
        AssessmentType::ASSIGNMENT,
        AssessmentType::PROJECT,
    ];

    /**
     * Generate a comprehensive report card for a single student.
     */
    public function getStudentReport(User $student, User $authUser): array
    {
        // 1. Authorization + tenancy. Staff may read within their school; students and
        // parents may only read themselves / their own children.
        $this->assertCanViewStudent($student, $authUser);

        // 2. Attendance stats. `late` counts as attended; `excused` still counts toward the
        // recorded days but is excluded from the "attended" numerator.
        $attendance = DB::table('attendance_records')
            ->selectRaw('count(*) as total')
            ->selectRaw("sum(case when status = 'present' then 1 else 0 end) as present")
            ->selectRaw("sum(case when status = 'late' then 1 else 0 end) as late")
            ->selectRaw("sum(case when status = 'absent' then 1 else 0 end) as absent")
            ->where('student_id', $student->id)
            ->first();

        $totalDays = (int) ($attendance->total ?? 0);
        $presentDays = (int) ($attendance->present ?? 0);
        $lateDays = (int) ($attendance->late ?? 0);
        $absentDays = (int) ($attendance->absent ?? 0);
        $attendedDays = $presentDays + $lateDays;
        $attendanceRate = $totalDays > 0 ? round(($attendedDays / $totalDays) * 100, 2) : 100;

        // 3. Current class. Subject results and positions are scoped to the latest
        // enrollment so marks from a previous year do not leak into this report card.
        $enrollment = $student->enrollments()
            ->with(['schoolClass', 'schoolYear'])
            ->latest('enrolled_at')
            ->first();

        $classId = $enrollment?->school_class_id;
        $classSize = $classId !== null
            ? (int) DB::table('enrollments')->where('school_class_id', $classId)->count()
            : 0;

        // 4. Academic stats. Normalize each mark to a percentage of its assessment's max
        // score, then average, so a 20-mark quiz does not carry the same weight as a
        // 100-mark exam.
        $marks = $this->marksForStudent($student->id, $classId);
        $bands = GradeScale::forSchool($student->school);

        $percentages = $marks->map(fn (object $mark): float => $this->percentage($mark));
        $averageScore = $percentages->isNotEmpty() ? round($percentages->avg(), 2) : 0;
        $overallGrade = GradeScale::resolve($bands, $averageScore);

        $positions = $classId !== null
            ? $this->classPositions($student->id, $classId)
            : [];

        return [
            'student' => [
                'id' => $student->id,
                'name' => $student->name,
                'admission_no' => $student->studentProfile?->admission_no,
            ],
            'class' => $enrollment === null ? null : [
                'id' => $enrollment->school_class_id,
                'name' => $enrollment->schoolClass?->name,
                'school_year' => $enrollment->schoolYear?->name,
                'total_students' => $classSize,
            ],
            'attendance' => [
                'total_days' => $totalDays,
                'days_present' => $presentDays,
                'days_late' => $lateDays,
                'days_absent' => $absentDays,
                'attendance_rate' => "{$attendanceRate}%",
            ],
            'academics' => [
                'total_assessments' => $marks->count(),
                'average_score' => $averageScore,
                'grade' => $overallGrade['letter'],
                'remark' => $overallGrade['remark'],
            ],
            'subjects' => $this->subjectResults($marks, $bands),
            'positions' => $positions,
            // Class position is based on exams only; the rest are available in `positions`.
            'class_position' => $positions[AssessmentType::EXAM->value] ?? null,
            'grading_scale' => GradeScale::ranges($bands),
        ];
    }

    /**
     * Generate a performance summary for an entire class.
     */
    public function getClassReport(SchoolClass $class, User $authUser): array
    {
        // 1. Authorization + tenancy. Class reports are staff-only.
        if (! in_array($authUser->role, [UserRole::SUPER_ADMIN, UserRole::ADMIN, UserRole::TEACHER], true)) {
            abort(403, 'You are not allowed to view class reports.');
        }
        $this->ensureSameTenant($class, $authUser);

        // 2. Get all student IDs enrolled in this class.
        $studentIds = DB::table('enrollments')
            ->where('school_class_id', $class->id)
            ->pluck('student_id');

        // 3. Class average (normalized percentage per assessment, then averaged).
        $marks = DB::table('marks')
            ->join('assessments', 'assessments.id', '=', 'marks.assessment_id')
            ->whereIn('marks.student_id', $studentIds)
            ->select('marks.score', 'assessments.max_score')
            ->get();

        $percentages = $marks
            ->filter(fn ($mark) => (float) $mark->max_score > 0)
            ->map(fn ($mark) => ((float) $mark->score / (float) $mark->max_score) * 100);

        $classAverage = $percentages->isNotEmpty() ? round($percentages->avg(), 2) : 0;

        // 4. Class attendance rate (`late` counts as attended).
        $attendance = DB::table('attendance_records')
            ->selectRaw('count(*) as total')
            ->selectRaw("sum(case when status in ('present','late') then 1 else 0 end) as attended")
            ->where('school_class_id', $class->id)
            ->first();

        $totalAttendanceRecords = (int) ($attendance->total ?? 0);
        $attended = (int) ($attendance->attended ?? 0);
        $attendanceRate = $totalAttendanceRecords > 0
            ? round(($attended / $totalAttendanceRecords) * 100, 2)
            : 100;

        return [
            'class' => [
                'id' => $class->id,
                'name' => $class->name,
                'total_students' => $studentIds->count(),
            ],
            'performance' => [
                'class_average_score' => $classAverage,
                'attendance_rate' => "{$attendanceRate}%",
            ],
        ];
    }

    /**
     * Marks for a student, optionally limited to one class, with assessment metadata.
     *
     * @return Collection<int, object>
     */
    private function marksForStudent(int $studentId, ?int $classId): Collection
    {
        return DB::table('marks')
            ->join('assessments', 'assessments.id', '=', 'marks.assessment_id')
            ->join('subjects', 'subjects.id', '=', 'assessments.subject_id')
            ->where('marks.student_id', $studentId)
            ->when($classId !== null, fn ($query) => $query->where('assessments.school_class_id', $classId))
            ->select([
                'marks.score',
                'assessments.type',
                'assessments.max_score',
                'assessments.subject_id',
                'subjects.name as subject_name',
                'subjects.code as subject_code',
            ])
            ->get()
            ->filter(fn (object $mark): bool => (float) $mark->max_score > 0)
            ->values();
    }

    /**
     * One row per subject with its average, grade and per-type breakdown.
     *
     * @param  Collection<int, object>  $marks
     * @param  list<array{letter: string, min: int, remark: string}>  $bands
     * @return list<array<string, mixed>>
     */
    private function subjectResults(Collection $marks, array $bands): array
    {
        return $marks
            ->groupBy('subject_id')
            ->map(function (Collection $subjectMarks) use ($bands): array {
                $average = round($subjectMarks->map(fn (object $mark): float => $this->percentage($mark))->avg(), 2);
                $grade = GradeScale::resolve($bands, $average);

                $breakdown = [];

                foreach (self::ASSESSMENT_TYPE_ORDER as $type) {
                    $typeMarks = $subjectMarks->where('type', $type->value);

                    if ($typeMarks->isEmpty()) {
                        continue;
                    }

                    $breakdown[] = [
                        'type' => $type->value,
                        'label' => ucfirst($type->value),
                        'average_score' => round($typeMarks->map(fn (object $mark): float => $this->percentage($mark))->avg(), 2),
                        'count' => $typeMarks->count(),
                    ];
                }

                return [
                    'id' => (int) $subjectMarks->first()->subject_id,
                    'name' => $subjectMarks->first()->subject_name,
                    'code' => $subjectMarks->first()->subject_code,
                    'assessment_count' => $subjectMarks->count(),
                    'average_score' => $average,
                    'grade' => $grade['letter'],
                    'remark' => $grade['remark'],
                    'breakdown' => $breakdown,
                ];
            })
            ->sortBy('name')
            ->values()
            ->all();
    }

    /**
     * Position of one student in their class, per assessment type plus overall.
     *
     * The denominator is the number of students enrolled in the class, even when only
     * some of them have marks for a given type. Ties share the same position.
     *
     * @return array<string, array{label: string, position: int, of: int}>
     */
    private function classPositions(int $studentId, int $classId): array
    {
        $studentIds = DB::table('enrollments')
            ->where('school_class_id', $classId)
            ->pluck('student_id');

        if ($studentIds->isEmpty()) {
            return [];
        }

        $marks = DB::table('marks')
            ->join('assessments', 'assessments.id', '=', 'marks.assessment_id')
            ->whereIn('marks.student_id', $studentIds)
            ->where('assessments.school_class_id', $classId)
            ->select('marks.student_id', 'marks.score', 'assessments.max_score', 'assessments.type')
            ->get()
            ->filter(fn (object $mark): bool => (float) $mark->max_score > 0)
            ->values();

        if ($marks->isEmpty()) {
            return [];
        }

        $byStudent = $marks->groupBy('student_id');
        $classSize = $studentIds->count();
        $positions = [];

        foreach (self::ASSESSMENT_TYPE_ORDER as $type) {
            $position = $this->rank($byStudent, $studentId, $type->value);

            if ($position !== null) {
                $positions[$type->value] = [
                    'label' => ucfirst($type->value),
                    'position' => $position,
                    'of' => $classSize,
                ];
            }
        }

        $overall = $this->rank($byStudent, $studentId, null);

        if ($overall !== null) {
            $positions['overall'] = [
                'label' => 'Overall',
                'position' => $overall,
                'of' => $classSize,
            ];
        }

        return $positions;
    }

    /**
     * Rank a student against the class. `null` means the student has no marks of that type.
     *
     * @param  Collection<int, Collection<int, object>>  $byStudent
     */
    private function rank(Collection $byStudent, int $studentId, ?string $type): ?int
    {
        $averages = $byStudent->map(function (Collection $studentMarks) use ($type): ?float {
            $relevant = $type === null ? $studentMarks : $studentMarks->where('type', $type);

            if ($relevant->isEmpty()) {
                return null;
            }

            return $relevant->map(fn (object $mark): float => $this->percentage($mark))->avg();
        })->filter(fn (?float $average): bool => $average !== null);

        $studentAverage = null;

        foreach ($averages as $id => $average) {
            if ((int) $id === $studentId) {
                $studentAverage = $average;
                break;
            }
        }

        if ($studentAverage === null) {
            return null;
        }

        return $averages->filter(fn (float $average): bool => $average > $studentAverage)->count() + 1;
    }

    private function percentage(object $mark): float
    {
        return ((float) $mark->score / (float) $mark->max_score) * 100;
    }

    /**
     * Enforce both tenancy and per-role access for a single student report.
     */
    private function assertCanViewStudent(User $student, User $authUser): void
    {
        if ($student->role !== UserRole::STUDENT) {
            throw ValidationException::withMessages([
                'student' => ['The selected user is not a student.'],
            ]);
        }

        if ($authUser->role === UserRole::SUPER_ADMIN) {
            return;
        }

        // Cross-tenant records are 404s, even for staff, so other schools' ids are
        // indistinguishable from missing ones.
        $this->ensureSameTenant($student, $authUser);

        if ($authUser->role === UserRole::ADMIN || $authUser->role === UserRole::TEACHER) {
            return;
        }

        // Students can only read their own report; parents only their children's.
        if ($authUser->role === UserRole::STUDENT && $student->id === $authUser->id) {
            return;
        }
        if ($authUser->role === UserRole::PARENT
            && $authUser->children()->whereKey($student->id)->exists()) {
            return;
        }

        abort(403, 'You are not allowed to view this student report.');
    }
}
