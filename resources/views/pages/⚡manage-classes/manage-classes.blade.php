<div class="grid grid-cols-1 xl:grid-cols-3 gap-6">

    <!-- Create Form -->
    <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200 h-fit {{ $editingClassId ? 'ring-2 ring-indigo-500' : '' }}">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-medium text-gray-900">{{ $editingClassId ? 'Edit Class' : 'Create New Class' }}</h3>
            @if($editingClassId)
                <button wire:click="cancelEdit" class="text-sm text-gray-500 hover:text-gray-800 underline">Cancel</button>
            @endif
        </div>

        @if (session()->has('message'))
            <div class="bg-green-50 text-green-700 p-3 rounded-md mb-4 text-sm">{{ session('message') }}</div>
        @endif
        @if (session()->has('error'))
            <div class="bg-red-50 text-red-700 p-3 rounded-md mb-4 text-sm">{{ session('error') }}</div>
        @endif

        <form wire:submit="save" novalidate class="space-y-4">

            @unless($editingClassId)
                @if(auth()->user()->role === \App\Enums\UserRole::SUPER_ADMIN)
                    <div>
                        <label for="class-school" class="block text-sm font-medium text-gray-700 soma-required">School</label>
                        <livewire:searchable-select
                            wire:model.live="school_id"
                            :options="$schools"
                            :required="true"
                            input-id="class-school"
                            placeholder="Search schools..."
                            :invalid="$errors->has('school_id')"
                            :live="true"
                            :key="'class-school-select-'.$errors->has('school_id')"
                        />
                        <x-field-error field="school_id" id="class-school-error" />
                    </div>
                @endif
            @endunless

            <div>
                <label for="class-school-year" class="block text-sm font-medium text-gray-700 soma-required">Academic Year</label>
                <livewire:searchable-select
                    wire:model="school_year_id"
                    :options="$schoolYears"
                    :required="true"
                    input-id="class-school-year"
                    placeholder="{{ $schoolYears->isEmpty() ? 'Select a school first' : 'Search academic years...' }}"
                    :invalid="$errors->has('school_year_id')"
                    :key="'class-school-year-select-'.$school_id.'-'.$errors->has('school_year_id')"
                />
                <x-field-error field="school_year_id" id="class-school-year-error" />
            </div>

            <div>
                <label for="class-name" class="block text-sm font-medium text-gray-700 soma-required">Class Name (e.g., Form 1A)</label>
                <input id="class-name" type="text" wire:model="name" aria-required="true" @if ($errors->has('name')) aria-invalid="true" aria-describedby="class-name-error" @endif class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                <x-field-error field="name" id="class-name-error" />
            </div>

            <button type="submit" class="w-full bg-indigo-600 text-white py-2 px-4 rounded-md hover:bg-indigo-700 text-sm font-medium">
                <span wire:loading.remove wire:target="save">{{ $editingClassId ? 'Update Class' : 'Create Class' }}</span>
                <span wire:loading wire:target="save">Saving...</span>
            </button>
        </form>
    </div>

    <!-- List View -->
    <div class="xl:col-span-2 bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Class Name</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Academic Year</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse ($classes as $class)
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                            {{ $class->name }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                            {{ $class->schoolYear->name ?? 'Unknown' }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                            <button wire:click="edit({{ $class->id }})" class="text-indigo-600 hover:text-indigo-900 mr-3">Edit</button>
                            <button wire:click="confirmDelete({{ $class->id }})" class="text-red-600 hover:text-red-900">Delete</button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="px-6 py-4 text-center text-sm text-gray-500">No classes found. Create one!</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        <div class="px-6 py-4 border-t border-gray-200">
            {{ $classes->links() }}
        </div>
    </div>

    @if($confirmingDeletionId)
        <div class="fixed inset-0 bg-gray-900/50 flex items-center justify-center z-50">
            <div class="bg-white rounded-lg shadow-xl p-6 max-w-sm w-full">
                <h3 class="text-lg font-medium text-gray-900 mb-2">Delete class?</h3>
                <p class="text-sm text-gray-500 mb-6">Classes that still have enrollments or assessments cannot be deleted.</p>
                <div class="flex justify-end space-x-3">
                    <button wire:click="cancelDelete" class="px-4 py-2 text-sm text-gray-600 hover:text-gray-900">Cancel</button>
                    <button wire:click="delete" class="px-4 py-2 text-sm bg-red-600 text-white rounded-md hover:bg-red-700">Delete</button>
                </div>
            </div>
        </div>
    @endif
</div>