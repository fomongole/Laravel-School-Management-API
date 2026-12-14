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
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h2 class="text-2xl font-bold">{{ $report['student']['name'] }}</h2>
                        <p class="text-indigo-100">Admission No: {{ $report['student']['admission_no'] ?? 'N/A' }}</p>
                    </div>

                    <a
                        href="{{ route('reports.students.pdf', $report['student']['id']) }}"
                        class="inline-flex items-center gap-2 rounded-md bg-white px-3.5 py-2 text-sm font-semibold text-brand-800 shadow-sm transition hover:bg-brand-50"
                    >
                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10 3v9m0 0 3.5-3.5M10 12 6.5 8.5M4 15.5h12" />
                        </svg>
                        Download PDF
                    </a>
                </div>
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