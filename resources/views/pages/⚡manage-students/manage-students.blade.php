<div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
    <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200 h-fit {{ $editingStudentId ? 'ring-2 ring-indigo-500' : '' }}">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-medium text-gray-900">{{ $editingStudentId ? 'Edit Student' : 'Onboard New Student' }}</h3>
            @if($editingStudentId)
                <button wire:click="cancelEdit" class="text-sm text-gray-500 hover:text-gray-800 underline">Cancel</button>
            @endif
        </div>

        @if (session()->has('message'))
            <div class="bg-green-50 text-green-700 p-3 rounded-md mb-4 text-sm">{{ session('message') }}</div>
        @endif

        <form wire:submit="save" novalidate class="space-y-4">
            @unless($editingStudentId)
                @if(auth()->user()->role === \App\Enums\UserRole::SUPER_ADMIN)
                    <div>
                        <label for="student-school" class="block text-sm font-medium text-gray-700 soma-required">School</label>
                        <livewire:searchable-select
                            wire:model.live="school_id"
                            :options="$schools"
                            :required="true"
                            input-id="student-school"
                            placeholder="Search schools..."
                            :invalid="$errors->has('school_id')"
                            :live="true"
                            :key="'student-school-select-'.$errors->has('school_id')"
                        />
                        <x-field-error field="school_id" id="student-school-error" />
                    </div>
                @endif
            @endunless

            <!-- Inputs omitted for brevity, they are exactly the same as before -->
            <div>
                <label for="student-name" class="block text-sm font-medium text-gray-700 soma-required">Full Name</label>
                <input id="student-name" type="text" wire:model="name" aria-required="true" @if ($errors->has('name')) aria-invalid="true" aria-describedby="student-name-error" @endif class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                <x-field-error field="name" id="student-name-error" />
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label for="student-email" class="block text-sm font-medium text-gray-700 soma-required">Email</label>
                    <input id="student-email" type="email" wire:model="email" aria-required="true" @if ($errors->has('email')) aria-invalid="true" aria-describedby="student-email-error" @endif class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                    <x-field-error field="email" id="student-email-error" />
                </div>
                <div>
                    <label for="student-password" class="block text-sm font-medium text-gray-700 {{ $editingStudentId ? '' : 'soma-required' }}">Password {{ $editingStudentId ? '(Leave blank to keep)' : '' }}</label>
                    <input id="student-password" type="password" wire:model="password" @if (! $editingStudentId) aria-required="true" @endif @if ($errors->has('password')) aria-invalid="true" aria-describedby="student-password-error" @endif class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                    <x-field-error field="password" id="student-password-error" />
                </div>
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <span class="block text-sm font-medium text-gray-700">Admission No</span>
                    @if($editingStudentId)
                        <p class="mt-1 block w-full text-sm font-medium text-gray-900">{{ $editingAdmissionNo ?? 'Not issued' }}</p>
                        <p class="mt-1 text-xs text-gray-500">Issued by the system and cannot be changed.</p>
                    @else
                        <p class="mt-1 block w-full text-sm text-gray-500">Generated automatically on save.</p>
                        <p class="mt-1 text-xs text-gray-500">Each school has its own sequence, e.g. ADM-{{ now()->year }}-0001.</p>
                    @endif
                </div>
                <div>
                    <label for="student-date-of-birth" class="block text-sm font-medium text-gray-700 soma-required">Date of Birth</label>
                    <input id="student-date-of-birth" type="date" wire:model="date_of_birth" aria-required="true" @if ($errors->has('date_of_birth')) aria-invalid="true" aria-describedby="student-date-of-birth-error" @endif class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                    <x-field-error field="date_of_birth" id="student-date-of-birth-error" />
                </div>
            </div>
            <div>
                <label for="student-parent" class="block text-sm font-medium text-gray-700 soma-required">Parent / Guardian</label>
                <livewire:searchable-select
                    wire:model="parent_id"
                    :options="$parents"
                    :required="true"
                    option-description="parentProfile.phone"
                    input-id="student-parent"
                    placeholder="{{ $parents->isEmpty() ? (auth()->user()->role === \App\Enums\UserRole::SUPER_ADMIN && $school_id === '' ? 'Select a school first' : 'No parents in this school yet') : 'Search parents...' }}"
                    :invalid="$errors->has('parent_id')"
                    :key="'student-parent-select-'.$school_id.'-'.$editingStudentId.'-'.$errors->has('parent_id')"
                />
                <p class="mt-1 text-xs text-gray-500">The student's guardian contact comes from this parent. <a href="{{ route('parents') }}" class="underline">Onboard a parent first</a> if the list is empty.</p>
                <x-field-error field="parent_id" id="student-parent-error" />
            </div>

            <button type="submit" class="w-full bg-indigo-600 text-white py-2 rounded-md hover:bg-indigo-700 text-sm font-medium">
                {{ $editingStudentId ? 'Update Student' : 'Create Student' }}
            </button>
        </form>
    </div>

    <div class="xl:col-span-2 bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Student</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Admission No</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse ($students as $student)
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm font-medium text-gray-900">{{ $student->name }}</div>
                            <div class="text-sm text-gray-500">{{ $student->email }}</div>
                            <div class="text-xs text-gray-400">Parent: {{ $student->parents->first()?->name ?? 'not linked' }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $student->studentProfile?->admission_no ?? 'N/A' }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                            <button wire:click="edit({{ $student->id }})" class="text-indigo-600 hover:text-indigo-900 mr-3">Edit</button>
                            <button wire:click="confirmDelete({{ $student->id }})" class="text-red-600 hover:text-red-900">Delete</button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="px-6 py-4 text-center text-sm text-gray-500">No students found.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="px-6 py-4 border-t border-gray-200">{{ $students->links() }}</div>
    </div>

    @if($confirmingDeletionId)
        <div class="fixed inset-0 bg-gray-900/50 flex items-center justify-center z-50">
            <div class="bg-white rounded-lg shadow-xl p-6 max-w-sm w-full">
                <h3 class="text-lg font-medium text-gray-900 mb-2">Delete student?</h3>
                <p class="text-sm text-gray-500 mb-6">This permanently removes the student account, profile, enrollments, marks and attendance history.</p>
                <div class="flex justify-end space-x-3">
                    <button wire:click="$set('confirmingDeletionId', null)" class="px-4 py-2 text-sm text-gray-600 hover:text-gray-900">Cancel</button>
                    <button wire:click="delete" class="px-4 py-2 text-sm bg-red-600 text-white rounded-md hover:bg-red-700">Delete</button>
                </div>
            </div>
        </div>
    @endif
</div>