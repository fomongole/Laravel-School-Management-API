<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\Enrollment;
use App\Models\SchoolClass;
use App\Models\SchoolYear;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class EnrollmentService
{
    public function create(array $data, User $authUser): Enrollment
    {
        // 1. Fetch the entities
        $student = User::findOrFail($data['student_id']);
        $schoolClass = SchoolClass::findOrFail($data['school_class_id']);
        $schoolYear = SchoolYear::findOrFail($data['school_year_id']);

        // 2. Security Check: Ensure all belong to the same school
        // If the admin is a Super Admin, they can do anything. Otherwise, enforce school matching.
        if ($authUser->role !== UserRole::SUPER_ADMIN) {
            $this->ensureBelongsToSchool($student, $authUser->school_id, 'student_id');
            $this->ensureBelongsToSchool($schoolClass, $authUser->school_id, 'school_class_id');
            $this->ensureBelongsToSchool($schoolYear, $authUser->school_id, 'school_year_id');
        }

        // 3. Ensure the user is actually a Student
        if ($student->role !== UserRole::STUDENT) {
            throw ValidationException::withMessages([
                'student_id' => ['The selected user is not a student.']
            ]);
        }

        // 4. Ensure the class belongs to the year
        if ($schoolClass->school_year_id !== $schoolYear->id) {
            throw ValidationException::withMessages([
                'school_class_id' => ['The selected class does not belong to the specified school year.']
            ]);
        }

        // 5. Create the Enrollment (The DB unique constraint will catch duplicates)
        return Enrollment::create([
            'student_id' => $student->id,
            'school_class_id' => $schoolClass->id,
            'school_year_id' => $schoolYear->id,
            'enrolled_at' => $data['enrolled_at'] ?? now(),
            'status' => 'active',
        ])->load(['student.studentProfile', 'schoolClass', 'schoolYear']);
    }

    private function ensureBelongsToSchool($model, $schoolId, $field)
    {
        if ($model->school_id !== $schoolId) {
            throw ValidationException::withMessages([
                $field => ["The selected {$field} does not belong to your school."]
            ]);
        }
    }
}