<div>
    <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200 mb-6">
        <label for="report-student" class="block text-lg font-medium text-gray-900 soma-required mb-2">Select a Student to Generate Report</label>
        <livewire:searchable-select
            wire:model.live="selectedStudentId"
            :options="$students"
            :invalid="$errors->has('selectedStudentId')"
            :required="true"
            option-description="studentProfile.admission_no"
            input-id="report-student"
            placeholder="Search students..."
            :live="true"
            :key="'report-student-select'"
        />
        <x-field-error field="selectedStudentId" id="report-student-error" />
    </div>

    @if($report)
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
            <div class="bg-indigo-600 p-6 text-white">
                <h2 class="text-2xl font-bold">{{ $report['student']['name'] }}</h2>
                <p class="text-indigo-100">Admission No: {{ $report['student']['admission_no'] ?? 'N/A' }}</p>
            </div>

            <div class="grid grid-cols-2 divide-x divide-gray-200 border-b border-gray-200">
                <div class="p-6 text-center">
                    <p class="text-sm text-gray-500 uppercase tracking-wider mb-1">Attendance Rate</p>
                    <p class="text-4xl font-bold text-gray-900">{{ $report['attendance']['attendance_rate'] }}</p>
                    <p class="text-sm text-gray-500 mt-1">{{ $report['attendance']['days_present'] }} / {{ $report['attendance']['total_days'] }} Days</p>
                </div>
                <div class="p-6 text-center">
                    <p class="text-sm text-gray-500 uppercase tracking-wider mb-1">Average Score</p>
                    <p class="text-4xl font-bold text-gray-900">{{ $report['academics']['average_score'] }}</p>
                    <p class="text-sm text-gray-500 mt-1">Across {{ $report['academics']['total_assessments'] }} Assessments</p>
                </div>
            </div>
        </div>
    @endif
</div>