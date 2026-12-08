<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\Assessment;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class AssessmentService
{
    public function create(array $data, User $authUser): Assessment
    {
        $schoolClass = SchoolClass::findOrFail($data['school_class_id']);
        $subject = Subject::findOrFail($data['subject_id']);

        // 1. Multi-Tenancy Security Check
        if ($authUser->role !== UserRole::SUPER_ADMIN) {
            if ($schoolClass->school_id !== $authUser->school_id) {
                throw ValidationException::withMessages(['school_class_id' => ['Class does not belong to your school.']]);
            }
            if ($subject->school_id !== $authUser->school_id) {
                throw ValidationException::withMessages(['subject_id' => ['Subject does not belong to your school.']]);
            }
        }

        // 2. Business Logic: Ensure subject and class belong to the same school
        if ($schoolClass->school_id !== $subject->school_id) {
            throw ValidationException::withMessages(['subject_id' => ['The subject and class do not belong to the same school.']]);
        }

        return Assessment::create([
            'school_id' => $schoolClass->school_id,
            'school_class_id' => $schoolClass->id,
            'subject_id' => $subject->id,
            'name' => $data['name'],
            'type' => $data['type'],
            'max_score' => $data['max_score'],
            'date' => $data['date'],
        ]);
    }

    /**
     * Fetch paginated assessments for the authenticated user's school.
     */
    public function getForUser(User $authUser): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        $query = Assessment::with(['schoolClass', 'subject'])->latest();

        if ($authUser->role !== UserRole::SUPER_ADMIN) {
            $query->where('school_id', $authUser->school_id);
        }

        return $query->paginate(10);
    }
}