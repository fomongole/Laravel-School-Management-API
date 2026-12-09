<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\UserRole;
use App\Models\SchoolClass;
use App\Models\User;
use App\Services\Concerns\EnsuresTenantAccess;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReportService
{
    use EnsuresTenantAccess;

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

        // 3. Academic stats. Normalize each mark to a percentage of its assessment's max score,
        // then average, so a 20-mark quiz does not carry the same weight as a 100-mark exam.
        $marks = DB::table('marks')
            ->join('assessments', 'assessments.id', '=', 'marks.assessment_id')
            ->where('marks.student_id', $student->id)
            ->select('marks.score', 'assessments.max_score')
            ->get();

        $percentages = $marks
            ->filter(fn ($mark) => (float) $mark->max_score > 0)
            ->map(fn ($mark) => ((float) $mark->score / (float) $mark->max_score) * 100);

        $averageScore = $percentages->isNotEmpty() ? round($percentages->avg(), 2) : 0;

        return [
            'student' => [
                'id' => $student->id,
                'name' => $student->name,
                'admission_no' => $student->studentProfile?->admission_no,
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
            ],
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
