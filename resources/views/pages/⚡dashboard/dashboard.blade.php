<div>
    <h2 class="text-2xl font-semibold text-gray-900 mb-6">Dashboard Overview</h2>

    <!-- Stats Grid -->
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
        <!-- Students -->
        <div class="bg-white overflow-hidden shadow-sm border border-gray-200 rounded-lg p-5 flex items-center">
            <div class="flex-shrink-0 bg-indigo-500 rounded-xl p-3 text-white" aria-hidden="true">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 19.25h5.25v-1.5a3.75 3.75 0 0 0-5.67-3.22M16 19.25H8m8 0v-1.5c0-.45-.08-.89-.23-1.3M8 19.25H2.75v-1.5a3.75 3.75 0 0 1 5.67-3.22M8 19.25v-1.5c0-.45.08-.89.23-1.3m0 0a6 6 0 0 1 7.54 0M15.5 7.25a3.25 3.25 0 1 1-6.5 0 3.25 3.25 0 0 1 6.5 0Zm4.25 2a2.5 2.5 0 1 1-5 0 2.5 2.5 0 0 1 5 0ZM9.25 9.25a2.5 2.5 0 1 1-5 0 2.5 2.5 0 0 1 5 0Z" />
                </svg>
            </div>
            <div class="ml-5">
                <dt class="text-sm font-medium text-gray-500">Total Students</dt>
                <dd class="text-3xl font-semibold text-gray-900">{{ $totalStudents }}</dd>
            </div>
        </div>

        <!-- Teachers -->
        <div class="bg-white overflow-hidden shadow-sm border border-gray-200 rounded-lg p-5 flex items-center">
            <div class="flex-shrink-0 bg-green-500 rounded-xl p-3 text-white" aria-hidden="true">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm-7.5 8.25a7.5 7.5 0 0 1 15 0v.75h-15v-.75Z" />
                </svg>
            </div>
            <div class="ml-5">
                <dt class="text-sm font-medium text-gray-500">Total Teachers</dt>
                <dd class="text-3xl font-semibold text-gray-900">{{ $totalTeachers }}</dd>
            </div>
        </div>

        <!-- Classes -->
        <div class="bg-white overflow-hidden shadow-sm border border-gray-200 rounded-lg p-5 flex items-center">
            <div class="flex-shrink-0 bg-yellow-500 rounded-xl p-3 text-white" aria-hidden="true">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 21h18M5.25 21V6.75L12 3l6.75 3.75V21M9 9.75h.008v.008H9V9.75Zm0 3.75h.008v.008H9V13.5Zm0 3.75h.008v.008H9v-.008Zm6-7.5h.008v.008H15V9.75Zm0 3.75h.008v.008H15V13.5Zm0 3.75h.008v.008H15v-.008Z" />
                </svg>
            </div>
            <div class="ml-5">
                <dt class="text-sm font-medium text-gray-500">Total Classes</dt>
                <dd class="text-3xl font-semibold text-gray-900">{{ $totalClasses }}</dd>
            </div>
        </div>

        <!-- Subjects -->
        <div class="bg-white overflow-hidden shadow-sm border border-gray-200 rounded-lg p-5 flex items-center">
            <div class="flex-shrink-0 bg-purple-500 rounded-xl p-3 text-white" aria-hidden="true">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4.5 5.25A2.25 2.25 0 0 1 6.75 3H20.25v15H6.75A2.25 2.25 0 0 0 4.5 20.25v-15ZM4.5 5.25v15m4.5-12h6m-6 3.75h7.5" />
                </svg>
            </div>
            <div class="ml-5">
                <dt class="text-sm font-medium text-gray-500">Total Subjects</dt>
                <dd class="text-3xl font-semibold text-gray-900">{{ $totalSubjects }}</dd>
            </div>
        </div>
    </div>
</div>