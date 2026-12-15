<div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
    <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200 h-fit {{ $editingParentId ? 'ring-2 ring-indigo-500' : '' }}">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-medium text-gray-900">{{ $editingParentId ? 'Edit Parent' : 'Onboard New Parent' }}</h3>
            @if($editingParentId)
                <button wire:click="cancelEdit" class="text-sm text-gray-500 hover:text-gray-800 underline">Cancel</button>
            @endif
        </div>

        @if (session()->has('message'))
            <div class="bg-green-50 text-green-700 p-3 rounded-md mb-4 text-sm">{{ session('message') }}</div>
        @endif

        <form wire:submit="save" novalidate class="space-y-4">
            @unless($editingParentId)
                @if(auth()->user()->role === \App\Enums\UserRole::SUPER_ADMIN)
                    <div>
                        <label for="parent-school" class="block text-sm font-medium text-gray-700 soma-required">School</label>
                        <livewire:searchable-select
                            wire:model.live="school_id"
                            :options="$schools"
                            :required="true"
                            input-id="parent-school"
                            placeholder="Search schools..."
                            :invalid="$errors->has('school_id')"
                            :live="true"
                            :key="'parent-school-select-'.$errors->has('school_id')"
                        />
                        <x-field-error field="school_id" id="parent-school-error" />
                    </div>
                @endif
            @endunless

            <div>
                <label for="parent-name" class="block text-sm font-medium text-gray-700 soma-required">Full Name</label>
                <input id="parent-name" type="text" wire:model="name" aria-required="true" @if ($errors->has('name')) aria-invalid="true" aria-describedby="parent-name-error" @endif class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                <x-field-error field="name" id="parent-name-error" />
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label for="parent-email" class="block text-sm font-medium text-gray-700 soma-required">Email</label>
                    <input id="parent-email" type="email" wire:model="email" aria-required="true" @if ($errors->has('email')) aria-invalid="true" aria-describedby="parent-email-error" @endif class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                    <x-field-error field="email" id="parent-email-error" />
                </div>
                <div>
                    <label for="parent-password" class="block text-sm font-medium text-gray-700 {{ $editingParentId ? '' : 'soma-required' }}">Password {{ $editingParentId ? '(Leave blank to keep)' : '' }}</label>
                    <input id="parent-password" type="password" wire:model="password" @if (! $editingParentId) aria-required="true" @endif @if ($errors->has('password')) aria-invalid="true" aria-describedby="parent-password-error" @endif class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                    <x-field-error field="password" id="parent-password-error" />
                </div>
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label for="parent-phone" class="block text-sm font-medium text-gray-700">Phone</label>
                    <input id="parent-phone" type="text" wire:model="phone" @if ($errors->has('phone')) aria-invalid="true" aria-describedby="parent-phone-error" @endif class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                    <x-field-error field="phone" id="parent-phone-error" />
                </div>
                <div>
                    <label for="parent-relationship" class="block text-sm font-medium text-gray-700">Relationship</label>
                    <input id="parent-relationship" type="text" wire:model="relationship" @if ($errors->has('relationship')) aria-invalid="true" aria-describedby="parent-relationship-error" @endif class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                    <x-field-error field="relationship" id="parent-relationship-error" />
                </div>
            </div>
            <div>
                <label for="parent-occupation" class="block text-sm font-medium text-gray-700">Occupation</label>
                <input id="parent-occupation" type="text" wire:model="occupation" @if ($errors->has('occupation')) aria-invalid="true" aria-describedby="parent-occupation-error" @endif class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                <x-field-error field="occupation" id="parent-occupation-error" />
            </div>
            <div>
                <label for="parent-students" class="block text-sm font-medium text-gray-700">Linked Students</label>
                <livewire:searchable-select
                    wire:model="student_ids"
                    :options="$students"
                    option-description="studentProfile.admission_no"
                    input-id="parent-students"
                    placeholder="Search and select students..."
                    :multiple="true"
                    :invalid="$errors->has('student_ids') || count($errors->get('student_ids.*')) > 0"
                    :key="'parent-linked-students-select-'.$school_id.'-'.$editingParentId.'-'.($errors->has('student_ids') || count($errors->get('student_ids.*')) > 0)"
                />
                <p class="mt-1 text-xs text-gray-500">Search and select one or more students.</p>
                <x-field-error field="student_ids.*" id="parent-students-error" />
            </div>

            <button type="submit" class="w-full bg-indigo-600 text-white py-2 rounded-md hover:bg-indigo-700 text-sm font-medium">
                {{ $editingParentId ? 'Update Parent' : 'Create Parent' }}
            </button>
        </form>
    </div>

    <div class="xl:col-span-2 bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Parent</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Children</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse ($parents as $parent)
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm font-medium text-gray-900">{{ $parent->name }}</div>
                            <div class="text-sm text-gray-500">{{ $parent->email }}</div>
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-500">
                            @forelse($parent->children as $child)
                                <div>{{ $child->name }}</div>
                            @empty
                                <span class="text-gray-400">None linked</span>
                            @endforelse
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                            <button wire:click="edit({{ $parent->id }})" class="text-indigo-600 hover:text-indigo-900 mr-3">Edit</button>
                            <button wire:click="confirmDelete({{ $parent->id }})" class="text-red-600 hover:text-red-900">Delete</button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="px-6 py-4 text-center text-sm text-gray-500">No parents found.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="px-6 py-4 border-t border-gray-200">{{ $parents->links() }}</div>
    </div>

    @if($confirmingDeletionId)
        <div class="fixed inset-0 bg-gray-900/50 flex items-center justify-center z-50">
            <div class="bg-white rounded-lg shadow-xl p-6 max-w-sm w-full">
                <h3 class="text-lg font-medium text-gray-900 mb-2">Delete parent?</h3>
                <p class="text-sm text-gray-500 mb-6">This permanently removes the parent account. Student records are not affected.</p>
                <div class="flex justify-end space-x-3">
                    <button wire:click="cancelDelete" class="px-4 py-2 text-sm text-gray-600 hover:text-gray-900">Cancel</button>
                    <button wire:click="delete" class="px-4 py-2 text-sm bg-red-600 text-white rounded-md hover:bg-red-700">Delete</button>
                </div>
            </div>
        </div>
    @endif
</div>