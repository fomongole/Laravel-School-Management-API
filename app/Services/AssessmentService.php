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
}
