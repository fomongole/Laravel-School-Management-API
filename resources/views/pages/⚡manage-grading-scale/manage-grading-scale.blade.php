<div class="space-y-6">
    <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h2 class="text-lg font-medium text-gray-900">Grading Scale</h2>
                <p class="mt-1 text-sm text-gray-500">
                    Report cards use these grades and remarks. A grade applies from its starting
                    percentage up to the next grade's start, so the scale always covers 0–100%.
                </p>
            </div>

            <a href="{{ route('reports') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-900">
                Back to reports
            </a>
        </div>

        @if (session()->has('message'))
            <div class="mt-4 bg-green-50 text-green-700 p-3 rounded-md text-sm">{{ session('message') }}</div>
        @endif
        @if (session()->has('error'))
            <div class="mt-4 bg-red-50 text-red-700 p-3 rounded-md text-sm">{{ session('error') }}</div>
        @endif
        @error('bands')
            <div class="mt-4 bg-red-50 text-red-700 p-3 rounded-md text-sm" role="alert">{{ $message }}</div>
        @enderror

        @if(auth()->user()->role === \App\Enums\UserRole::SUPER_ADMIN)
            <div class="mt-4 max-w-sm">
                <label for="grading-school" class="block text-sm font-medium text-gray-700">School</label>
                <livewire:searchable-select
                    wire:model.live="selectedSchoolId"
                    :options="$schools"
                    :required="true"
                    input-id="grading-school"
                    placeholder="Search schools..."
                    :invalid="$errors->has('selectedSchoolId')"
                    :live="true"
                    :key="'grading-school-select-'.$errors->has('selectedSchoolId')"
                />
                <x-field-error field="selectedSchoolId" id="grading-school-error" />
            </div>
        @endif

        @if($schools->isEmpty())
            <p class="mt-6 text-sm text-gray-500">There are no schools to configure yet.</p>
        @elseif($this->canEdit())
            <form wire:submit="save" novalidate class="mt-6">
                <div class="overflow-x-auto">
                    <table class="min-w-[640px] w-full divide-y divide-gray-200">
                        <thead>
                            <tr class="text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                <th class="py-3 pr-4 w-28">Grade</th>
                                <th class="py-3 pr-4 w-40">Starts at (%)</th>
                                <th class="py-3 pr-4">Remark</th>
                                <th class="py-3 w-16 text-right">Remove</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach($bands as $index => $band)
                                <tr>
                                    <td class="py-3 pr-4">
                                        <label class="sr-only" for="grade-letter-{{ $index }}">Grade letter</label>
                                        <input
                                            id="grade-letter-{{ $index }}"
                                            type="text"
                                            wire:model.live.debounce.300ms="bands.{{ $index }}.letter"
                                            maxlength="4"
                                            aria-required="true"
                                            @if ($errors->has("bands.{$index}.letter")) aria-invalid="true" aria-describedby="grade-letter-{{ $index }}-error" @endif
                                            class="block w-full rounded-md border-gray-300 text-sm"
                                        >
                                        <x-field-error field="bands.{{ $index }}.letter" id="grade-letter-{{ $index }}-error" />
                                    </td>
                                    <td class="py-3 pr-4">
                                        <label class="sr-only" for="grade-min-{{ $index }}">Starting percentage</label>
                                        <input
                                            id="grade-min-{{ $index }}"
                                            type="number"
                                            min="0"
                                            max="100"
                                            step="1"
                                            wire:model.live.debounce.300ms="bands.{{ $index }}.min"
                                            aria-required="true"
                                            @if ($errors->has("bands.{$index}.min")) aria-invalid="true" aria-describedby="grade-min-{{ $index }}-error" @endif
                                            class="block w-full rounded-md border-gray-300 text-sm"
                                        >
                                        <x-field-error field="bands.{{ $index }}.min" id="grade-min-{{ $index }}-error" />
                                    </td>
                                    <td class="py-3 pr-4">
                                        <label class="sr-only" for="grade-remark-{{ $index }}">Remark</label>
                                        <input
                                            id="grade-remark-{{ $index }}"
                                            type="text"
                                            wire:model.live.debounce.300ms="bands.{{ $index }}.remark"
                                            maxlength="40"
                                            aria-required="true"
                                            @if ($errors->has("bands.{$index}.remark")) aria-invalid="true" aria-describedby="grade-remark-{{ $index }}-error" @endif
                                            class="block w-full rounded-md border-gray-300 text-sm"
                                        >
                                        <x-field-error field="bands.{{ $index }}.remark" id="grade-remark-{{ $index }}-error" />
                                    </td>
                                    <td class="py-3 text-right">
                                        <button
                                            type="button"
                                            wire:click="confirmRemoveBand({{ $index }})"
                                            @disabled(count($bands) <= 1)
                                            class="text-sm text-red-600 hover:text-red-900 disabled:text-gray-300 disabled:cursor-not-allowed"
                                        >
                                            Remove
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-5 flex flex-wrap items-center gap-3">
                    <button
                        type="submit"
                        wire:loading.attr="disabled"
                        wire:target="save"
                        @disabled(! $hasUnsavedChanges)
                        class="bg-indigo-600 text-white px-4 py-2 rounded-md hover:bg-indigo-700 text-sm font-medium disabled:opacity-50 disabled:cursor-not-allowed"
                    >
                        <span wire:loading.remove wire:target="save">Save grading scale</span>
                        <span wire:loading wire:target="save">Saving...</span>
                    </button>
                    <button type="button" wire:click="addBand" class="px-4 py-2 rounded-md border border-gray-300 text-sm font-medium text-gray-700 hover:bg-gray-50">
                        Add grade
                    </button>
                    <button type="button" wire:click="resetToDefault" class="px-4 py-2 text-sm font-medium text-gray-500 hover:text-gray-800">
                        Reset to standard
                    </button>
                    @if(! $hasUnsavedChanges)
                        <span class="text-xs text-gray-400">No changes to save.</span>
                    @endif
                </div>
            </form>
        @else
            <p class="mt-4 text-sm text-gray-500">
                Only school admins can change the grading scale. You can still review the grades below.
            </p>
        @endif
    </div>

    <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200">
        <h3 class="text-sm font-semibold text-gray-900">Resulting grade bands</h3>
        <p class="mt-1 text-sm text-gray-500">This is how scores map to grades on report cards.</p>

        <div class="mt-4 flex flex-wrap gap-2">
            @forelse($ranges as $range)
                <span class="inline-flex items-center gap-2 rounded-full border border-gray-200 bg-gray-50 px-3 py-1.5 text-sm text-gray-700">
                    <span class="font-semibold text-gray-900">{{ $range['letter'] }}</span>
                    <span>{{ $range['min'] }}–{{ $range['max'] }}%</span>
                    <span class="text-gray-400">·</span>
                    <span class="text-gray-500">{{ $range['remark'] }}</span>
                </span>
            @empty
                <span class="text-sm text-gray-500">Add at least one grade to preview the scale.</span>
            @endforelse
        </div>
    </div>

    @if($confirmingRemovalIndex !== null)
        <div class="fixed inset-0 bg-gray-900/50 flex items-center justify-center z-50">
            <div class="bg-white rounded-lg shadow-xl p-6 max-w-sm w-full">
                <h3 class="text-lg font-medium text-gray-900 mb-2">Remove grade?</h3>
                <p class="text-sm text-gray-500 mb-6">
                    @if($confirmingRemoval)
                        Remove the <span class="font-medium text-gray-700">{{ $confirmingRemoval['letter'] !== '' ? $confirmingRemoval['letter'] : 'selected' }}</span>
                        grade (from {{ $confirmingRemoval['min'] }}%). This only takes effect when you save the grading scale.
                    @else
                        Remove this grade row? This only takes effect when you save the grading scale.
                    @endif
                </p>
                <div class="flex justify-end space-x-3">
                    <button wire:click="cancelRemoveBand" class="px-4 py-2 text-sm text-gray-600 hover:text-gray-900">Cancel</button>
                    <button wire:click="removeBand" class="px-4 py-2 text-sm bg-red-600 text-white rounded-md hover:bg-red-700">Remove</button>
                </div>
            </div>
        </div>
    @endif
</div>
