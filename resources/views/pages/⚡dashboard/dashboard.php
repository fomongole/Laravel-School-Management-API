<?php

use App\Enums\UserRole;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts.admin')] class extends Component
{
    public function render()
    {
        $user = auth()->user();
        $schoolId = $user->school_id;

        // Super-admins have no school_id. Counting with `where('school_id', null)` would
        // silently return zero for every tile, so they get platform-wide totals instead.
        $scope = fn ($query) => $user->role === UserRole::SUPER_ADMIN
            ? $query
            : $query->where('school_id', $schoolId);

        return $this->view([
            'totalStudents' => $scope(User::where('role', UserRole::STUDENT))->count(),
            'totalTeachers' => $scope(User::where('role', UserRole::TEACHER))->count(),
            'totalClasses' => $scope(SchoolClass::query())->count(),
            'totalSubjects' => $scope(Subject::query())->count(),
        ]);
    }
};
