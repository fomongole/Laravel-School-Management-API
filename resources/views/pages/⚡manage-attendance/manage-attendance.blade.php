<div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200">
    <h3 class="text-lg font-medium text-gray-900 mb-4">Mark Daily Attendance</h3>

    @if (session()->has('message'))
        <div class="bg-green-50 text-green-700 p-3 rounded-md mb-4 text-sm">{{ session('message') }}</div>
    @endif
    @if (session()->has('error'))
        <div class="bg-red-50 text-red-700 p-3 rounded-md mb-4 text-sm">{{ session('error') }}</div>
    @endif

    <form wire:submit="save" novalidate>
    <!-- Filters -->
    <div class="grid max-w-3xl grid-cols-1 gap-4 mb-6 sm:grid-cols-2">
        <div>
            <label for="attendance-date" class="block text-sm font-medium text-gray-700 soma-required">Date</label>
            <input id="attendance-date" type="date" wire:model.live="date" aria-required="true" @if ($errors->has('date')) aria-invalid="true" aria-describedby="attendance-date-error" @endif class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
            <x-field-error field="date" id="attendance-date-error" />
        </div>
        <div>
            <label for="attendance-class" class="block text-sm font-medium text-gray-700 soma-required">Class</label>
            <livewire:searchable-select
                wire:model.live="school_class_id"
                :options="$classes"
                :required="true"
                :invalid="$errors->has('school_class_id')"
                option-description="schoolYear.name"
                input-id="attendance-class"
                placeholder="Search classes..."
                :live="true"
                :key="'attendance-class-select-'.$errors->has('school_class_id')"
            />
            <x-field-error field="school_class_id" id="attendance-class-error" />
        </div>
    </div>

    @if(!empty($students))
        <!-- Bulk Actions -->
        <div class="flex space-x-2 mb-4">
            <button wire:click="markAll('present')" type="button" class="px-3 py-1 bg-green-100 text-green-800 rounded-md text-sm font-medium hover:bg-green-200">Mark All Present</button>
            <button wire:click="markAll('absent')" type="button" class="px-3 py-1 bg-red-100 text-red-800 rounded-md text-sm font-medium hover:bg-red-200">Mark All Absent</button>
        </div>

        <!-- Student List -->
        <div class="overflow-hidden">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Student</th>
                        <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @foreach ($students as $student)
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900">{{ $student->name }}</div>
                                <div class="text-sm text-gray-500">{{ $student->studentProfile?->admission_no ?? 'No Adm No' }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                <div class="flex justify-center space-x-4">
                                    @foreach(\App\Enums\AttendanceStatus::cases() as $status)
                                        <x-choice-field
                                            type="radio"
                                            :wire:model="'attendance.'.$student->id"
                                            value="{{ $status->value }}"
                                            :aria-invalid="$errors->has('attendance.'.$student->id) ? 'true' : null"
                                            :aria-describedby="$errors->has('attendance.'.$student->id) ? 'attendance-'.$student->id.'-error' : null"
                                        >
                                            <span class="capitalize">{{ $status->value }}</span>
                                        </x-choice-field>
                                    @endforeach
                                </div>
                                <x-field-error :field="'attendance.'.$student->id" :id="'attendance-'.$student->id.'-error'" />
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-6 flex justify-end">
            <button type="submit" wire:loading.attr="disabled" wire:target="save" class="bg-indigo-600 text-white py-2 px-6 rounded-md hover:bg-indigo-700 text-sm font-medium">
                <span wire:loading.remove wire:target="save">Save Attendance</span>
                <span wire:loading wire:target="save">Saving...</span>
            </button>
        </div>
    @elseif($school_class_id)
        <div class="text-center py-8 text-gray-500 text-sm">
            No students enrolled in this class, or no class selected.
        </div>
    @else
        <div class="text-center py-8 text-gray-500 text-sm">
            Select a class to start taking attendance.
        </div>
    @endif
    </form>
</div>