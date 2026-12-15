<div class="space-y-6">
    <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200">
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
                        @if($report['class'])
                            <p class="mt-1 text-sm text-indigo-100">
                                {{ $report['class']['name'] }}
                                @if($report['class']['school_year']) · {{ $report['class']['school_year'] }} @endif
                                · {{ $report['class']['total_students'] }} students
                            </p>
                        @endif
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

            <div class="grid grid-cols-1 gap-px bg-gray-200 sm:grid-cols-3">
                <div class="bg-white p-6 text-center">
                    <p class="text-sm text-gray-500 uppercase tracking-wider mb-1">Attendance Rate</p>
                    <p class="text-4xl font-bold text-gray-900">{{ $report['attendance']['attendance_rate'] }}</p>
                    <p class="text-sm text-gray-500 mt-1">{{ $report['attendance']['days_present'] }} / {{ $report['attendance']['total_days'] }} Days</p>
                </div>
                <div class="bg-white p-6 text-center">
                    <p class="text-sm text-gray-500 uppercase tracking-wider mb-1">Average Score</p>
                    <p class="text-4xl font-bold text-gray-900">{{ number_format((float) $report['academics']['average_score'], 1) }}%</p>
                    <p class="text-sm text-gray-500 mt-1">
                        Grade {{ $report['academics']['grade'] }} · {{ $report['academics']['remark'] }}
                    </p>
                </div>
                <div class="bg-white p-6 text-center">
                    <p class="text-sm text-gray-500 uppercase tracking-wider mb-1">Exam Position</p>
                    @if($report['class_position'])
                        <p class="text-4xl font-bold text-gray-900">
                            {{ \App\Services\GradeScale::ordinal($report['class_position']['position']) }}
                        </p>
                        <p class="text-sm text-gray-500 mt-1">of {{ $report['class_position']['of'] }} students</p>
                    @else
                        <p class="text-4xl font-bold text-gray-300">—</p>
                        <p class="text-sm text-gray-500 mt-1">No exam results yet</p>
                    @endif
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-200 px-6 py-4">
                <div>
                    <h3 class="text-lg font-medium text-gray-900">Subject results</h3>
                    <p class="text-sm text-gray-500">Scores are normalised per assessment before averaging.</p>
                </div>
                @if(in_array(auth()->user()->role, [\App\Enums\UserRole::ADMIN, \App\Enums\UserRole::SUPER_ADMIN], true))
                    <a href="{{ route('grading-scale') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-900">
                        Manage grading scale
                    </a>
                @endif
            </div>

            @if(count($report['subjects']) > 0)
                <div class="overflow-x-auto">
                    <table class="min-w-[720px] w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Subject</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Assessments</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Average</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Grade</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Remark</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @foreach($report['subjects'] as $subject)
                                <tr>
                                    <td class="px-6 py-4">
                                        <p class="text-sm font-medium text-gray-900">
                                            {{ $subject['name'] }}
                                            @if($subject['code'])
                                                <span class="font-normal text-gray-400">({{ $subject['code'] }})</span>
                                            @endif
                                        </p>
                                        <div class="mt-1.5 flex flex-wrap gap-1.5">
                                            @foreach($subject['breakdown'] as $part)
                                                <span class="inline-flex items-center rounded-full bg-gray-100 px-2 py-0.5 text-xs text-gray-600">
                                                    {{ $part['label'] }} {{ number_format((float) $part['average_score'], 1) }}%
                                                    <span class="sr-only">across {{ $part['count'] }} assessments</span>
                                                </span>
                                            @endforeach
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 text-right">{{ $subject['assessment_count'] }}</td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold text-gray-900 text-right">{{ number_format((float) $subject['average_score'], 1) }}%</td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="inline-flex rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-700">{{ $subject['grade'] }}</span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $subject['remark'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="px-6 py-8 text-center text-sm text-gray-500">No assessment results have been recorded for this student yet.</p>
            @endif
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200 lg:col-span-2">
                <h3 class="text-lg font-medium text-gray-900">Class positions</h3>
                <p class="mt-1 text-sm text-gray-500">Ranking within {{ $report['class']['name'] ?? 'the class' }}, based on normalised averages. Ties share a position.</p>

                @if(count($report['positions']) > 0)
                    <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3">
                        @foreach($report['positions'] as $position)
                            <div class="rounded-md border border-gray-200 bg-gray-50 px-3 py-2.5">
                                <p class="text-xs font-medium uppercase tracking-wider text-gray-500">{{ $position['label'] }}</p>
                                <p class="mt-1 text-lg font-semibold text-gray-900">
                                    {{ \App\Services\GradeScale::ordinal($position['position']) }}
                                    <span class="text-sm font-normal text-gray-500">of {{ $position['of'] }}</span>
                                </p>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="mt-4 text-sm text-gray-500">Class positions are available once classmates have marks.</p>
                @endif
            </div>

            <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200">
                <h3 class="text-sm font-semibold text-gray-900">Grading scale</h3>
                <dl class="mt-3 space-y-1.5">
                    @foreach($report['grading_scale'] as $range)
                        <div class="flex items-center justify-between gap-2 text-sm">
                            <dt class="font-medium text-gray-900">{{ $range['letter'] }}</dt>
                            <dd class="text-gray-500">{{ $range['min'] }}–{{ $range['max'] }}%</dd>
                            <dd class="text-xs text-gray-400">{{ $range['remark'] }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>
        </div>
    @endif
</div>
