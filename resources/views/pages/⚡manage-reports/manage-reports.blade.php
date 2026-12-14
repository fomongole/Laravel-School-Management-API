<div class="max-w-3xl mx-auto">
    <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200 mb-6">
        <label class="block text-lg font-medium text-gray-900 mb-2">Select a Student to Generate Report</label>
        <select wire:model.live="selectedStudentId" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
            <option value="">Choose a student...</option>
            @foreach($students as $student)
                <option value="{{ $student->id }}">{{ $student->name }} ({{ $student->studentProfile?->admission_no ?? 'No Adm' }})</option>
            @endforeach
        </select>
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