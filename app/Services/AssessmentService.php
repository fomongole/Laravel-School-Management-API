<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\UserRole;
use App\Models\Assessment;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\User;
use App\Services\Concerns\EnsuresTenantAccess;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

class AssessmentService
{
    use EnsuresTenantAccess;

    public function create(array $data, User $authUser): Assessment
    {
        $schoolClass = SchoolClass::findOrFail($data['school_class_id']);
        $subject = Subject::findOrFail($data['subject_id']);

        // 1. Multi-Tenancy Security Check (cross-tenant records are 404s).
        $this->ensureSameTenant($schoolClass, $authUser);
        $this->ensureSameTenant($subject, $authUser);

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
    public function getForUser(User $authUser): LengthAwarePaginator
    {
        $query = Assessment::with(['schoolClass', 'subject'])->latest();

        if ($authUser->role !== UserRole::SUPER_ADMIN) {
            $query->where('school_id', $authUser->school_id);
        }

        return $query->paginate(10);
    }

    /**
     * Resolve an assessment the acting user may manage, or hide it behind a 404.
     */
    public function find(Assessment $assessment, User $authUser): Assessment
    {
        $this->ensureSameTenant($assessment, $authUser);

        return $assessment->load(['schoolClass', 'subject']);
    }

    /**
     * Update an assessment. Only supplied fields are changed.
     *
     * Moving an assessment that already has marks to another class would orphan those
     * marks, so that specific change is rejected with a 422.
     */
    public function update(Assessment $assessment, array $data, User $authUser): Assessment
    {
        $this->find($assessment, $authUser);

        $schoolClass = SchoolClass::findOrFail($data['school_class_id'] ?? $assessment->school_class_id);
        $subject = Subject::findOrFail($data['subject_id'] ?? $assessment->subject_id);

        $this->ensureSameTenant($schoolClass, $authUser);
        $this->ensureSameTenant($subject, $authUser);

        if ($schoolClass->school_id !== $subject->school_id) {
            throw ValidationException::withMessages([
                'subject_id' => ['The subject and class do not belong to the same school.'],
            ]);
        }

        if ((int) $schoolClass->id !== (int) $assessment->school_class_id && $assessment->marks()->exists()) {
            throw ValidationException::withMessages([
                'school_class_id' => ['You cannot move an assessment that already has marks to another class.'],
            ]);
        }

        $assessment->update([
            'school_id' => $schoolClass->school_id,
            'school_class_id' => $schoolClass->id,
            'subject_id' => $subject->id,
            'name' => $data['name'] ?? $assessment->name,
            'type' => $data['type'] ?? $assessment->type,
            'max_score' => $data['max_score'] ?? $assessment->max_score,
            'date' => $data['date'] ?? $assessment->date,
        ]);

        return $assessment->refresh()->load(['schoolClass', 'subject']);
    }

    /**
     * Delete an assessment. Its marks are removed by the foreign-key cascade.
     */
    public function delete(Assessment $assessment, User $authUser): void
    {
        $this->find($assessment, $authUser);

        $assessment->delete();
    }
}
