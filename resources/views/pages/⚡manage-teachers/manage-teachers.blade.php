<div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
    <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200 h-fit {{ $editingTeacherId ? 'ring-2 ring-indigo-500' : '' }}">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-medium text-gray-900">{{ $editingTeacherId ? 'Edit Teacher' : 'Onboard New Teacher' }}</h3>
            @if($editingTeacherId)
                <button wire:click="cancelEdit" class="text-sm text-gray-500 hover:text-gray-800 underline">Cancel</button>
            @endif
        </div>

        @if (session()->has('message'))
            <div class="bg-green-50 text-green-700 p-3 rounded-md mb-4 text-sm">{{ session('message') }}</div>
        @endif

        <form wire:submit="save" novalidate class="space-y-4">
            @unless($editingTeacherId)
                @if(auth()->user()->role === \App\Enums\UserRole::SUPER_ADMIN)
                    <div>
                        <label for="teacher-school" class="block text-sm font-medium text-gray-700 soma-required">School</label>
                        <livewire:searchable-select
                            wire:model="school_id"
                            :options="$schools"
                            :required="true"
                            input-id="teacher-school"
                            placeholder="Search schools..."
                            :invalid="$errors->has('school_id')"
                            :key="'teacher-school-select-'.$errors->has('school_id')"
                        />
                        <x-field-error field="school_id" id="teacher-school-error" />
                    </div>
                @endif
            @endunless

            <div>
                <label for="teacher-name" class="block text-sm font-medium text-gray-700 soma-required">Full Name</label>
                <input id="teacher-name" type="text" wire:model="name" aria-required="true" @if ($errors->has('name')) aria-invalid="true" aria-describedby="teacher-name-error" @endif class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                <x-field-error field="name" id="teacher-name-error" />
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label for="teacher-email" class="block text-sm font-medium text-gray-700 soma-required">Email</label>
                    <input id="teacher-email" type="email" wire:model="email" aria-required="true" @if ($errors->has('email')) aria-invalid="true" aria-describedby="teacher-email-error" @endif class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                    <x-field-error field="email" id="teacher-email-error" />
                </div>
                <div>
                    <label for="teacher-password" class="block text-sm font-medium text-gray-700 {{ $editingTeacherId ? '' : 'soma-required' }}">Password {{ $editingTeacherId ? '(Leave blank to keep)' : '' }}</label>
                    <input id="teacher-password" type="password" wire:model="password" @if (! $editingTeacherId) aria-required="true" @endif @if ($errors->has('password')) aria-invalid="true" aria-describedby="teacher-password-error" @endif class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                    <x-field-error field="password" id="teacher-password-error" />
                </div>
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <span class="block text-sm font-medium text-gray-700">Employee No</span>
                    @if($editingTeacherId)
                        <p class="mt-1 block w-full text-sm font-medium text-gray-900">{{ $editingEmployeeNo ?? 'Not issued' }}</p>
                        <p class="mt-1 text-xs text-gray-500">Issued by the system and cannot be changed.</p>
                    @else
                        <p class="mt-1 block w-full text-sm text-gray-500">Generated automatically on save.</p>
                        <p class="mt-1 text-xs text-gray-500">Each school has its own sequence, e.g. EMP-{{ now()->year }}-0001.</p>
                    @endif
                </div>
                <div>
                    <label for="teacher-hire-date" class="block text-sm font-medium text-gray-700">Hire Date</label>
                    <input id="teacher-hire-date" type="date" wire:model="hire_date" @if ($errors->has('hire_date')) aria-invalid="true" aria-describedby="teacher-hire-date-error" @endif class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                    <x-field-error field="hire_date" id="teacher-hire-date-error" />
                </div>
            </div>
            <div>
                <label for="teacher-qualification" class="block text-sm font-medium text-gray-700">Qualification</label>
                <input id="teacher-qualification" type="text" wire:model="qualification" @if ($errors->has('qualification')) aria-invalid="true" aria-describedby="teacher-qualification-error" @endif class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                <x-field-error field="qualification" id="teacher-qualification-error" />
            </div>

            <button type="submit" class="w-full bg-indigo-600 text-white py-2 rounded-md hover:bg-indigo-700 text-sm font-medium">
                {{ $editingTeacherId ? 'Update Teacher' : 'Create Teacher' }}
            </button>
        </form>
    </div>

    <div class="xl:col-span-2 bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Teacher</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Employee No</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse ($teachers as $teacher)
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm font-medium text-gray-900">{{ $teacher->name }}</div>
                            <div class="text-sm text-gray-500">{{ $teacher->email }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $teacher->teacherProfile?->employee_no ?? 'N/A' }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                            <button wire:click="edit({{ $teacher->id }})" class="text-indigo-600 hover:text-indigo-900 mr-3">Edit</button>
                            <button wire:click="confirmDelete({{ $teacher->id }})" class="text-red-600 hover:text-red-900">Delete</button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="px-6 py-4 text-center text-sm text-gray-500">No teachers found.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="px-6 py-4 border-t border-gray-200">{{ $teachers->links() }}</div>
    </div>

    @if($confirmingDeletionId)
        <div class="fixed inset-0 bg-gray-900/50 flex items-center justify-center z-50">
            <div class="bg-white rounded-lg shadow-xl p-6 max-w-sm w-full">
                <h3 class="text-lg font-medium text-gray-900 mb-2">Delete teacher?</h3>
                <p class="text-sm text-gray-500 mb-6">This permanently removes the teacher account and profile.</p>
                <div class="flex justify-end space-x-3">
                    <button wire:click="cancelDelete" class="px-4 py-2 text-sm text-gray-600 hover:text-gray-900">Cancel</button>
                    <button wire:click="delete" class="px-4 py-2 text-sm bg-red-600 text-white rounded-md hover:bg-red-700">Delete</button>
                </div>
            </div>
        </div>
    @endif
</div>