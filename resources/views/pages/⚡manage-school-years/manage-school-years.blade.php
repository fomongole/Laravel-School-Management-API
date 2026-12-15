<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

    <!-- Create Form (Left Column) -->
    <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200 h-fit {{ $editingYearId ? 'ring-2 ring-indigo-500' : '' }}">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-medium text-gray-900">{{ $editingYearId ? 'Edit School Year' : 'Add New Year' }}</h3>
            @if($editingYearId)
                <button wire:click="cancelEdit" class="text-sm text-gray-500 hover:text-gray-800 underline">Cancel</button>
            @endif
        </div>

        @if (session()->has('message'))
            <div class="bg-green-50 text-green-700 p-3 rounded-md mb-4 text-sm">
                {{ session('message') }}
            </div>
        @endif
        @if (session()->has('error'))
            <div class="bg-red-50 text-red-700 p-3 rounded-md mb-4 text-sm">
                {{ session('error') }}
            </div>
        @endif

        <form wire:submit="save" novalidate class="space-y-4">
            @unless($editingYearId)
                @if(auth()->user()->role === \App\Enums\UserRole::SUPER_ADMIN)
                    <div>
                        <label for="school-year-school" class="block text-sm font-medium text-gray-700 soma-required">School</label>
                        <livewire:searchable-select
                            wire:model="school_id"
                            :options="$schools"
                            :required="true"
                            input-id="school-year-school"
                            placeholder="Search schools..."
                            :invalid="$errors->has('school_id')"
                            :key="'school-year-school-select-'.$errors->has('school_id')"
                        />
                        <x-field-error field="school_id" id="school-year-school-error" />
                    </div>
                @endif
            @endunless

            <div>
                <label for="school-year-name" class="block text-sm font-medium text-gray-700 soma-required">Name (e.g., 2025/2026)</label>
                <input
                    id="school-year-name"
                    type="text"
                    wire:model="name"
                    x-data="somaAcademicYear"
                    x-on:input="format($event)"
                    x-on:keydown="keydown($event)"
                    inputmode="numeric"
                    placeholder="----/----"
                    autocomplete="off"
                    aria-required="true"
                    @if ($errors->has('name')) aria-invalid="true" aria-describedby="school-year-name-error" @endif
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                >
                <p class="mt-1 text-xs text-gray-500">Type the years only — the slash is added for you.</p>
                <x-field-error field="name" id="school-year-name-error" />
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label for="school-year-start-date" class="block text-sm font-medium text-gray-700 soma-required">Start Date</label>
                    <input id="school-year-start-date" type="date" wire:model="start_date" aria-required="true" @if ($errors->has('start_date')) aria-invalid="true" aria-describedby="school-year-start-date-error" @endif class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                    <x-field-error field="start_date" id="school-year-start-date-error" />
                </div>
                <div>
                    <label for="school-year-end-date" class="block text-sm font-medium text-gray-700 soma-required">End Date</label>
                    <input id="school-year-end-date" type="date" wire:model="end_date" aria-required="true" @if ($errors->has('end_date')) aria-invalid="true" aria-describedby="school-year-end-date-error" @endif class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                    <x-field-error field="end_date" id="school-year-end-date-error" />
                </div>
            </div>

            <div class="min-h-0">
                <x-choice-field
                    type="checkbox"
                    wire:model="is_active"
                    id="is_active"
                    :aria-invalid="$errors->has('is_active') ? 'true' : null"
                    :aria-describedby="$errors->has('is_active') ? 'school-year-is-active-error' : null"
                >
                    Set as Active Year
                </x-choice-field>
            </div>
            <x-field-error field="is_active" id="school-year-is-active-error" />

            <button type="submit" class="w-full bg-indigo-600 text-white py-2 px-4 rounded-md hover:bg-indigo-700 text-sm font-medium">
                <span wire:loading.remove wire:target="save">{{ $editingYearId ? 'Update Year' : 'Save Year' }}</span>
                <span wire:loading wire:target="save">Saving...</span>
            </button>
        </form>
    </div>

    <!-- List View (Right Column) -->
    <div class="lg:col-span-2 bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Dates</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse ($years as $year)
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                            {{ $year->name }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                            {{ $year->start_date->format('M d, Y') }} - {{ $year->end_date->format('M d, Y') }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            @if($year->is_active)
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">Active</span>
                            @else
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-gray-100 text-gray-800">Inactive</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                            <button wire:click="edit({{ $year->id }})" class="text-indigo-600 hover:text-indigo-900 mr-3">Edit</button>
                            <button wire:click="confirmDelete({{ $year->id }})" class="text-red-600 hover:text-red-900">Delete</button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-6 py-4 text-center text-sm text-gray-500">No school years found. Create one!</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="px-6 py-4 border-t border-gray-200">
            {{ $years->links() }}
        </div>
    </div>

    @if($confirmingDeletionId)
        <div class="fixed inset-0 bg-gray-900/50 flex items-center justify-center z-50">
            <div class="bg-white rounded-lg shadow-xl p-6 max-w-sm w-full">
                <h3 class="text-lg font-medium text-gray-900 mb-2">Delete school year?</h3>
                <p class="text-sm text-gray-500 mb-6">Years that still have classes or enrollments cannot be deleted.</p>
                <div class="flex justify-end space-x-3">
                    <button wire:click="cancelDelete" class="px-4 py-2 text-sm text-gray-600 hover:text-gray-900">Cancel</button>
                    <button wire:click="delete" class="px-4 py-2 text-sm bg-red-600 text-white rounded-md hover:bg-red-700">Delete</button>
                </div>
            </div>
        </div>
    @endif
</div>