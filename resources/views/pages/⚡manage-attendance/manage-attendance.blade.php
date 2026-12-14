<div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200">
    <h3 class="text-lg font-medium text-gray-900 mb-4">Mark Daily Attendance</h3>

    @if (session()->has('message'))
        <div class="bg-green-50 text-green-700 p-3 rounded-md mb-4 text-sm">{{ session('message') }}</div>
    @endif
    @if (session()->has('error'))
        <div class="bg-red-50 text-red-700 p-3 rounded-md mb-4 text-sm">{{ session('error') }}</div>
    @endif

    <!-- Filters -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
        <div>
            <label class="block text-sm font-medium text-gray-700">Date</label>
            <input type="date" wire:model.live="date" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700">Class</label>
            <select wire:model.live="school_class_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                <option value="">Select a Class...</option>
                @foreach($classes as $class)
                    <option value="{{ $class->id }}">{{ $class->name }} ({{ $class->schoolYear->name ?? '' }})</option>
                @endforeach
            </select>
        </div>
    </div>

    @if(!empty($students))
        <!-- Bulk Actions -->
        <div class="flex space-x-2 mb-4">
            <button wire:click="markAll('present')" type="button" class="px-3 py-1 bg-green-100 text-green-800 rounded-md text-sm font-medium hover:bg-green-200">Mark All Present</button>
            <button wire:click="markAll('absent')" type="button" class="px-3 py-1 bg-red-100 text-red-800 rounded-md text-sm font-medium hover:bg-red-200">Mark All Absent</button>
        </div>

        <!-- Student List -->
        <div class="border border-gray-200 rounded-lg overflow-hidden">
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
                                        <label class="inline-flex items-center">
                                            <input type="radio" wire:model="attendance.{{ $student->id }}" value="{{ $status->value }}" class="form-radio text-indigo-600 focus:ring-indigo-500">
                                            <span class="ml-2 text-sm text-gray-700 capitalize">{{ $status->value }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-6 flex justify-end">
            <button wire:click="save" wire:loading.attr="disabled" class="bg-indigo-600 text-white py-2 px-6 rounded-md hover:bg-indigo-700 text-sm font-medium">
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
</div>