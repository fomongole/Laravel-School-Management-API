<?php

use Livewire\Component;
use Livewire\Attributes\Layout;
use App\Models\User;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Enums\UserRole;

new #[Layout('layouts.admin')] class extends Component {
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
?>

<div>
    <h2 class="text-2xl font-semibold text-gray-900 mb-6">Dashboard Overview</h2>
    
    <!-- Stats Grid -->
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
        <!-- Students -->
        <div class="bg-white overflow-hidden shadow-sm border border-gray-200 rounded-lg p-5 flex items-center">
            <div class="flex-shrink-0 bg-indigo-500 rounded-md p-3 text-white">SVG</div>
            <div class="ml-5">
                <dt class="text-sm font-medium text-gray-500">Total Students</dt>
                <dd class="text-3xl font-semibold text-gray-900">{{ $totalStudents }}</dd>
            </div>
        </div>

        <!-- Teachers -->
        <div class="bg-white overflow-hidden shadow-sm border border-gray-200 rounded-lg p-5 flex items-center">
            <div class="flex-shrink-0 bg-green-500 rounded-md p-3 text-white">SVG</div>
            <div class="ml-5">
                <dt class="text-sm font-medium text-gray-500">Total Teachers</dt>
                <dd class="text-3xl font-semibold text-gray-900">{{ $totalTeachers }}</dd>
            </div>
        </div>

        <!-- Classes -->
        <div class="bg-white overflow-hidden shadow-sm border border-gray-200 rounded-lg p-5 flex items-center">
            <div class="flex-shrink-0 bg-yellow-500 rounded-md p-3 text-white">SVG</div>
            <div class="ml-5">
                <dt class="text-sm font-medium text-gray-500">Total Classes</dt>
                <dd class="text-3xl font-semibold text-gray-900">{{ $totalClasses }}</dd>
            </div>
        </div>

        <!-- Subjects -->
        <div class="bg-white overflow-hidden shadow-sm border border-gray-200 rounded-lg p-5 flex items-center">
            <div class="flex-shrink-0 bg-purple-500 rounded-md p-3 text-white">SVG</div>
            <div class="ml-5">
                <dt class="text-sm font-medium text-gray-500">Total Subjects</dt>
                <dd class="text-3xl font-semibold text-gray-900">{{ $totalSubjects }}</dd>
            </div>
        </div>
    </div>
</div>