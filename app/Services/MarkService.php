<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\UserRole;
use App\Models\Assessment;
use App\Models\Mark;
use App\Models\User;
use App\Services\Concerns\EnsuresTenantAccess;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MarkService
{
    use EnsuresTenantAccess;

    public function storeBulk(array $data, User $authUser): int
    {
        $assessment = Assessment::findOrFail($data['assessment_id']);

        // 1. Multi-Tenancy Security Check (assessment ownership). Cross-tenant is a 404.
        $this->ensureSameTenant($assessment, $authUser);

        // Preload class roster for a class-scoped, single-query membership check.
        $enrolledStudentIds = $assessment->schoolClass()
            ->firstOrFail()
            ->enrollments()
            ->pluck('student_id')
            ->all();
        $enrolledLookup = array_flip($enrolledStudentIds);

        // 2. Execute in a transaction so a bad row rejects the whole batch.
        DB::transaction(function () use ($data, $assessment, $authUser, $enrolledLookup) {
            foreach ($data['marks'] as $markData) {
                $student = User::findOrFail($markData['student_id']);

                // A student from another school is hidden behind a 404, exactly like a missing id.
                $this->ensureBelongsToSchool($student, $assessment->school_id);

                // Domain guard: only enrolled students may receive marks.
                if ($student->role !== UserRole::STUDENT || ! isset($enrolledLookup[$student->id])) {
                    throw ValidationException::withMessages([
                        'marks' => ["Student {$student->id} is not an enrolled student in this class."],
                    ]);
                }

                // 3. Business Rule: Score cannot exceed max score.
                if ($markData['score'] > $assessment->max_score) {
                    throw ValidationException::withMessages([
                        'marks' => ["Student ID {$markData['student_id']} scored {$markData['score']}, which exceeds the max score of {$assessment->max_score}."],
                    ]);
                }

                Mark::updateOrCreate(
                    [
                        'assessment_id' => $assessment->id,
                        'student_id' => $markData['student_id'],
                    ],
                    [
                        'score' => $markData['score'],
                        'graded_by' => $authUser->id,
                    ]
                );
            }
        });

        return count($data['marks']);
    }
}
