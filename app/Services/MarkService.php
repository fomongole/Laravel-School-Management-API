<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\Assessment;
use App\Models\Mark;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MarkService
{
    public function storeBulk(array $data, User $authUser): int
    {
        $assessment = Assessment::findOrFail($data['assessment_id']);

        // 1. Multi-Tenancy Security Check
        if ($authUser->role !== UserRole::SUPER_ADMIN && $assessment->school_id !== $authUser->school_id) {
            throw ValidationException::withMessages([
                'assessment_id' => ['This assessment does not belong to your school.']
            ]);
        }

        $now = now();

        // 2. Execute in a transaction
        DB::transaction(function () use ($data, $assessment, $authUser, $now) {
            foreach ($data['marks'] as $markData) {
                
                // 3. Business Rule: Score cannot exceed max score
                if ($markData['score'] > $assessment->max_score) {
                    throw ValidationException::withMessages([
                        'marks' => ["Student ID {$markData['student_id']} scored {$markData['score']}, which exceeds the max score of {$assessment->max_score}."]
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