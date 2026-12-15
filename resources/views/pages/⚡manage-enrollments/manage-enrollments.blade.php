<div class="grid grid-cols-1 xl:grid-cols-3 gap-6">

    <!-- Create Form -->
    <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200 h-fit">
        <h3 class="text-lg font-medium text-gray-900 mb-4">Enroll Student</h3>

        @if (session()->has('message'))
            <div class="bg-green-50 text-green-700 p-3 rounded-md mb-4 text-sm">{{ session('message') }}</div>
        @endif
        @if (session()->has('error'))
            <div class="bg-red-50 text-red-700 p-3 rounded-md mb-4 text-sm">{{ session('error') }}</div>
        @endif

        <form wire:submit="save" novalidate class="space-y-4">

            <div>
                <label for="enrollment-student" class="block text-sm font-medium text-gray-700 soma-required">Student</label>
                <livewire:searchable-select
                    wire:model.live="student_id"
                    :options="$students"
                    :required="true"
                    option-description="studentProfile.admission_no"
                    input-id="enrollment-student"
                    placeholder="Search students..."
                    :invalid="$errors->has('student_id')"
                    :live="true"
                    :key="'enrollment-student-select-'.$errors->has('student_id')"
                />
                <x-field-error field="student_id" id="enrollment-student-error" />
            </div>

            <div>
                <label for="enrollment-school-year" class="block text-sm font-medium text-gray-700 soma-required">Academic Year</label>
                <livewire:searchable-select
                    wire:model="school_year_id"
                    :options="$schoolYears"
                    :required="true"
                    input-id="enrollment-school-year"
                    placeholder="{{ $schoolYears->isEmpty() ? 'Select a student first' : 'Search academic years...' }}"
                    :invalid="$errors->has('school_year_id')"
                    :key="'enrollment-school-year-select-'.$student_id.'-'.$errors->has('school_year_id')"
                />
                <x-field-error field="school_year_id" id="enrollment-school-year-error" />
            </div>

            <div>
                <label for="enrollment-class" class="block text-sm font-medium text-gray-700 soma-required">Class</label>
                <livewire:searchable-select
                    wire:model="school_class_id"
                    :options="$classes"
                    :required="true"
                    option-description="schoolYear.name"
                    input-id="enrollment-class"
                    placeholder="{{ $classes->isEmpty() ? 'Select a student first' : 'Search classes...' }}"
                    :invalid="$errors->has('school_class_id')"
                    :key="'enrollment-class-select-'.$student_id.'-'.$errors->has('school_class_id')"
                />
                <x-field-error field="school_class_id" id="enrollment-class-error" />
            </div>

            <button type="submit" class="w-full bg-indigo-600 text-white py-2 px-4 rounded-md hover:bg-indigo-700 text-sm font-medium">
                <span wire:loading.remove wire:target="save">Enroll Student</span>
                <span wire:loading wire:target="save">Enrolling...</span>
            </button>
        </form>
    </div>

    <!-- List View -->
    <div class="xl:col-span-2 bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Student</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Class</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Year</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse ($enrollments as $enrollment)
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm font-medium text-gray-900">{{ $enrollment->student->name }}</div>
                            <div class="text-sm text-gray-500">{{ $enrollment->student->studentProfile?->admission_no ?? 'No Adm No' }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                            {{ $enrollment->schoolClass->name }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                            {{ $enrollment->schoolYear->name }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            @if($enrollment->status === 'active')
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">Active</span>
                            @elseif($enrollment->status === 'completed')
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-100 text-blue-800">Completed</span>
                            @else
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">Withdrawn</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                            @if($enrollment->status === 'active')
                                <button wire:click="setStatus({{ $enrollment->id }}, 'withdrawn')" class="text-red-600 hover:text-red-900 mr-3">Withdraw</button>
                            @else
                                <button wire:click="setStatus({{ $enrollment->id }}, 'active')" class="text-green-600 hover:text-green-900 mr-3">Reactivate</button>
                            @endif
                            <button wire:click="confirmDelete({{ $enrollment->id }})" class="text-gray-600 hover:text-gray-900">Delete</button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-6 py-4 text-center text-sm text-gray-500">No enrollments found. Enroll a student!</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        <div class="px-6 py-4 border-t border-gray-200">
            {{ $enrollments->links() }}
        </div>
    </div>

    @if($confirmingDeletionId)
        <div class="fixed inset-0 bg-gray-900/50 flex items-center justify-center z-50">
            <div class="bg-white rounded-lg shadow-xl p-6 max-w-sm w-full">
                <h3 class="text-lg font-medium text-gray-900 mb-2">Delete enrollment?</h3>
                <p class="text-sm text-gray-500 mb-6">This permanently removes the enrollment record. The student account is not affected.</p>
                <div class="flex justify-end space-x-3">
                    <button wire:click="cancelDelete" class="px-4 py-2 text-sm text-gray-600 hover:text-gray-900">Cancel</button>
                    <button wire:click="delete" class="px-4 py-2 text-sm bg-red-600 text-white rounded-md hover:bg-red-700">Delete</button>
                </div>
            </div>
        </div>
    @endif
</div>