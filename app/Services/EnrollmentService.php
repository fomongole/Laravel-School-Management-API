<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\UserRole;
use App\Models\Enrollment;
use App\Models\SchoolClass;
use App\Models\SchoolYear;
use App\Models\User;
use App\Services\Concerns\EnsuresTenantAccess;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

class EnrollmentService
{
    use EnsuresTenantAccess;

    public function create(array $data, User $authUser): Enrollment
    {
        // 1. Fetch the entities
        $student = User::findOrFail($data['student_id']);
        $schoolClass = SchoolClass::findOrFail($data['school_class_id']);
        $schoolYear = SchoolYear::findOrFail($data['school_year_id']);

        // 2. Security Check: Ensure all records belong to the same school as the actor.
        // Cross-tenant lookups are 404s (super-admins bypass this guard).
        $this->ensureSameTenant($student, $authUser);
        $this->ensureSameTenant($schoolClass, $authUser);
        $this->ensureSameTenant($schoolYear, $authUser);

        // 3. Ensure the user is actually a Student
        if ($student->role !== UserRole::STUDENT) {
            throw ValidationException::withMessages([
                'student_id' => ['The selected user is not a student.'],
            ]);
        }

        // 4. Ensure the class belongs to the year
        if ($schoolClass->school_year_id !== $schoolYear->id) {
            throw ValidationException::withMessages([
                'school_class_id' => ['The selected class does not belong to the specified school year.'],
            ]);
        }

        // 5. Create the Enrollment. We pre-check for a friendly 422; the DB unique constraint
        // still protects us against races.
        $exists = Enrollment::where('student_id', $student->id)
            ->where('school_year_id', $schoolYear->id)
            ->exists();
        if ($exists) {
            throw ValidationException::withMessages([
                'student_id' => ['This student is already enrolled for the selected school year.'],
            ]);
        }

        return Enrollment::create([
            'student_id' => $student->id,
            'school_class_id' => $schoolClass->id,
            'school_year_id' => $schoolYear->id,
            'enrolled_at' => $data['enrolled_at'] ?? now(),
            'status' => 'active',
        ])->load(['student.studentProfile', 'schoolClass', 'schoolYear']);
    }

    /**
     * Fetch paginated enrollments for the authenticated user's school.
     */
    public function getForUser(User $authUser): LengthAwarePaginator
    {
        // Eager load relationships to prevent N+1 queries in the UI, including the
        // nested student profile used for the admission number column.
        $query = Enrollment::with(['student.studentProfile', 'schoolClass', 'schoolYear'])->latest();

        // Multi-tenancy filter based on the student's school (or we could use the class's school)
        if ($authUser->role !== UserRole::SUPER_ADMIN) {
            $query->whereHas('student', function ($q) use ($authUser) {
                $q->where('school_id', $authUser->school_id);
            });
        }

        return $query->paginate(10);
    }

    /**
     * Resolve an enrollment the acting user may manage, or hide it behind a 404.
     *
     * Enrollments have no school_id of their own, so tenancy is derived from the student.
     */
    public function find(Enrollment $enrollment, User $authUser): Enrollment
    {
        $this->ensureSameTenant($enrollment->student, $authUser);

        return $enrollment->load(['student.studentProfile', 'schoolClass', 'schoolYear']);
    }

    /**
     * Update an enrollment's lifecycle. Class/year transfers are intentionally not allowed
     * here: they would break the "one class per student per year" invariant.
     */
    public function update(Enrollment $enrollment, array $data, User $authUser): Enrollment
    {
        $this->find($enrollment, $authUser);

        $status = $data['status'] ?? $enrollment->status;

        if (! in_array($status, ['active', 'completed', 'withdrawn'], true)) {
            throw ValidationException::withMessages([
                'status' => ['The status must be one of: active, completed, withdrawn.'],
            ]);
        }

        $enrollment->update([
            'status' => $status,
            'enrolled_at' => $data['enrolled_at'] ?? $enrollment->enrolled_at,
        ]);

        return $enrollment->refresh()->load(['student.studentProfile', 'schoolClass', 'schoolYear']);
    }

    /**
     * Remove an enrollment record.
     */
    public function delete(Enrollment $enrollment, User $authUser): void
    {
        $this->find($enrollment, $authUser);

        $enrollment->delete();
    }
}
