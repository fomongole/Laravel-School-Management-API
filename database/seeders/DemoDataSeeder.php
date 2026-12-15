<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\AssessmentType;
use App\Enums\AttendanceStatus;
use App\Enums\InvoiceStatus;
use App\Enums\UserRole;
use App\Models\Assessment;
use App\Models\Enrollment;
use App\Models\Invoice;
use App\Models\Mark;
use App\Models\Payment;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\SchoolYear;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Optional demo activity for local development.
 *
 * Populates enrollments, attendance, assessments/marks and invoices/payments so the
 * dashboard charts and report pages have realistic data. It is safe to run more than
 * once: records are matched on their natural keys.
 *
 * Values are derived from record ids rather than random numbers, so a fresh seed always
 * produces the same figures (useful for stable screenshots and demos). Dates are relative
 * to the day the seeder runs.
 */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $schools = School::with(['schoolYears', 'schoolClasses', 'subjects'])->get();

        if ($schools->isEmpty()) {
            $this->command?->warn('No schools found. Run DatabaseSeeder before the demo data seeder.');

            return;
        }

        foreach ($schools as $school) {
            $this->seedSchool($school);
        }

        $this->command?->info('Demo data seeded for '.$schools->count().' school(s).');
    }

    private function seedSchool(School $school): void
    {
        $year = $school->schoolYears->sortByDesc('start_date')->first();
        $classes = $school->schoolClasses->sortBy('id')->values();
        $subjects = $school->subjects->sortBy('id')->values();
        $students = User::where('school_id', $school->id)
            ->where('role', UserRole::STUDENT)
            ->orderBy('id')
            ->get();

        if (! $year || $classes->isEmpty() || $subjects->isEmpty() || $students->isEmpty()) {
            return;
        }

        $this->spreadStudentSignupDates($students);
        $enrollments = $this->seedEnrollments($students, $classes, $year);

        $this->seedAssessments($classes, $subjects, $enrollments);
        $this->seedAttendance($school, $enrollments);
        $this->seedInvoices($school, $students, $year);
    }

    /**
     * Spread freshly created student accounts over the last six months so the
     * "Student growth" chart has a trend instead of a single spike.
     *
     * @param  Collection<int, User>  $students
     */
    private function spreadStudentSignupDates(Collection $students): void
    {
        $students->values()->each(function (User $student, int $index) {
            if ($student->created_at->lte(now()->subDays(7))) {
                return;
            }

            $student->forceFill([
                'created_at' => now()->subDays(160 - (($index * 17) % 150)),
            ])->saveQuietly();
        });
    }

    /**
     * @param  Collection<int, User>  $students
     * @param  Collection<int, SchoolClass>  $classes
     * @return Collection<int, Enrollment>
     */
    private function seedEnrollments(Collection $students, Collection $classes, SchoolYear $year): Collection
    {
        return $students->values()->mapWithKeys(function (User $student, int $index) use ($classes, $year) {
            return [$student->id => Enrollment::firstOrCreate(
                ['student_id' => $student->id, 'school_year_id' => $year->id],
                [
                    'school_class_id' => $classes[$index % $classes->count()]->id,
                    'enrolled_at' => now()->subDays(175 - (($index * 13) % 170))->format('Y-m-d'),
                    'status' => 'active',
                ],
            )];
        });
    }

    /**
     * @param  Collection<int, SchoolClass>  $classes
     * @param  Collection<int, Subject>  $subjects
     * @param  Collection<int, Enrollment>  $enrollments
     */
    private function seedAssessments(Collection $classes, Collection $subjects, Collection $enrollments): void
    {
        // One exam, one quiz and one test per subject so report cards can show a
        // per-assessment-type breakdown and per-type class positions.
        $variants = [
            ['name' => 'Midterm', 'type' => AssessmentType::EXAM, 'max_score' => 100, 'days_ago' => 60, 'floor' => 45, 'range' => 54],
            ['name' => 'Quiz', 'type' => AssessmentType::QUIZ, 'max_score' => 20, 'days_ago' => 35, 'floor' => 8, 'range' => 13],
            ['name' => 'Test', 'type' => AssessmentType::TEST, 'max_score' => 50, 'days_ago' => 20, 'floor' => 20, 'range' => 31],
        ];

        foreach ($classes as $class) {
            $studentIds = $enrollments
                ->filter(fn (Enrollment $enrollment) => $enrollment->school_class_id === $class->id)
                ->keys();

            foreach ($subjects->values() as $index => $subject) {
                foreach ($variants as $variantIndex => $variant) {
                    $assessment = Assessment::firstOrCreate(
                        [
                            'school_class_id' => $class->id,
                            'subject_id' => $subject->id,
                            'name' => $variant['name'].' '.$subject->name,
                        ],
                        [
                            'school_id' => $class->school_id,
                            'type' => $variant['type'],
                            'max_score' => $variant['max_score'],
                            'date' => now()->subDays($variant['days_ago'] - ($index * 4))->format('Y-m-d'),
                        ],
                    );

                    foreach ($studentIds as $studentId) {
                        Mark::firstOrCreate(
                            ['assessment_id' => $assessment->id, 'student_id' => $studentId],
                            // Derived from stable ids (class, subject, student) rather than the
                            // assessment id, so scores survive a demo-data reset unchanged.
                            ['score' => $variant['floor'] + ((($class->id * 37) + ($subject->id * 23) + ($studentId * 7) + ($variantIndex * 19)) % $variant['range'])],
                        );
                    }
                }
            }
        }
    }

    /**
     * @param  Collection<int, Enrollment>  $enrollments
     */
    private function seedAttendance(School $school, Collection $enrollments): void
    {
        $markedBy = User::where('school_id', $school->id)
            ->whereIn('role', [UserRole::ADMIN->value, UserRole::TEACHER->value])
            ->value('id');

        $rows = [];

        for ($daysAgo = 0; $daysAgo <= 29; $daysAgo++) {
            $date = now()->subDays($daysAgo);

            if ($date->isWeekend()) {
                continue;
            }

            foreach ($enrollments as $studentId => $enrollment) {
                $rows[] = [
                    'school_id' => $school->id,
                    'school_class_id' => $enrollment->school_class_id,
                    'student_id' => $studentId,
                    'date' => $date->format('Y-m-d'),
                    'status' => $this->attendanceStatus($studentId, $daysAgo)->value,
                    'marked_by' => $markedBy,
                    'created_at' => $date,
                    'updated_at' => $date,
                ];
            }
        }

        foreach (array_chunk($rows, 200) as $chunk) {
            DB::table('attendance_records')->insertOrIgnore($chunk);
        }
    }

    /**
     * @param  Collection<int, User>  $students
     */
    private function seedInvoices(School $school, Collection $students, SchoolYear $year): void
    {
        $methods = ['cash', 'bank_transfer', 'mpesa'];

        foreach ($students->values() as $index => $student) {
            $createdAt = now()->startOfMonth()
                ->subMonths($index % 6)
                ->addDays(3 + ($index % 18));
            $total = (30 + (($student->id * 7) % 61)) * 1000;

            [$status, $amountPaid] = $this->invoiceOutcome($total, $student->id);

            $invoice = Invoice::firstOrCreate(
                ['invoice_no' => 'DEMO-'.$student->id],
                [
                    'school_id' => $school->id,
                    'student_id' => $student->id,
                    'school_year_id' => $year->id,
                    'total_amount' => $total,
                    'amount_paid' => $amountPaid,
                    'status' => $status,
                    'due_date' => $createdAt->copy()->addDays(30)->format('Y-m-d'),
                ],
            );

            if (! $invoice->wasRecentlyCreated) {
                continue;
            }

            $invoice->forceFill(['created_at' => $createdAt])->saveQuietly();

            if ($amountPaid <= 0) {
                continue;
            }

            $paidAt = $createdAt->copy()->addDays(2 + (($student->id * 13) % 19));

            Payment::firstOrCreate(
                ['reference' => 'DEMO-PAY-'.$invoice->id],
                [
                    'invoice_id' => $invoice->id,
                    'amount' => $amountPaid,
                    'method' => $methods[$index % count($methods)],
                    'paid_at' => ($paidAt->isFuture() ? now() : $paidAt)->format('Y-m-d'),
                ],
            );
        }
    }

    /**
     * Deterministic status mix: roughly 82% present, 8% late, 7% absent, 3% excused.
     */
    private function attendanceStatus(int $studentId, int $daysAgo): AttendanceStatus
    {
        $roll = (($studentId * 37) + ($daysAgo * 17)) % 100;

        return match (true) {
            $roll < 82 => AttendanceStatus::PRESENT,
            $roll < 90 => AttendanceStatus::LATE,
            $roll < 97 => AttendanceStatus::ABSENT,
            default => AttendanceStatus::EXCUSED,
        };
    }

    /**
     * Deterministic payment outcome: roughly 55% paid, 27% partial, 11% unpaid, 7% cancelled.
     *
     * @return array{0: InvoiceStatus, 1: int}
     */
    private function invoiceOutcome(int $total, int $studentId): array
    {
        $roll = ($studentId * 29) % 100;

        return match (true) {
            $roll < 55 => [InvoiceStatus::PAID, $total],
            $roll < 82 => [InvoiceStatus::PARTIAL, (int) round($total * (30 + (($studentId * 11) % 41)) / 100)],
            $roll < 93 => [InvoiceStatus::UNPAID, 0],
            default => [InvoiceStatus::CANCELLED, 0],
        };
    }
}
