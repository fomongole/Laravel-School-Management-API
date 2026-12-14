<div class="grid grid-cols-1 xl:grid-cols-3 gap-6">

    <!-- LEFT COLUMN: Create Form (Hidden during grading) -->
    <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200 h-fit {{ $selectedAssessment ? 'opacity-50 pointer-events-none' : '' }} {{ $editingAssessmentId ? 'ring-2 ring-indigo-500' : '' }}">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-medium text-gray-900">{{ $editingAssessmentId ? 'Edit Assessment' : 'Create Assessment' }}</h3>
            @if($editingAssessmentId)
                <button wire:click="cancelEdit" class="text-sm text-gray-500 hover:text-gray-800 underline">Cancel</button>
            @endif
        </div>

        @if (session()->has('message'))
            <div class="bg-green-50 text-green-700 p-3 rounded-md mb-4 text-sm">{{ session('message') }}</div>
        @endif

        <form wire:submit="saveAssessment" novalidate class="space-y-4">
            <div>
                <label for="assessment-class" class="block text-sm font-medium text-gray-700 soma-required">Class</label>
                <livewire:searchable-select
                    wire:model="school_class_id"
                    :options="$classes"
                    :required="true"
                    option-description="schoolYear.name"
                    input-id="assessment-class"
                    placeholder="Search classes..."
                    :invalid="$errors->has('school_class_id')"
                    :key="'assessment-class-select-'.$errors->has('school_class_id')"
                />
                <x-field-error field="school_class_id" id="assessment-class-error" />
            </div>

            <div>
                <label for="assessment-subject" class="block text-sm font-medium text-gray-700 soma-required">Subject</label>
                <livewire:searchable-select
                    wire:model="subject_id"
                    :options="$subjects"
                    :required="true"
                    input-id="assessment-subject"
                    placeholder="Search subjects..."
                    :invalid="$errors->has('subject_id')"
                    :key="'assessment-subject-select-'.$errors->has('subject_id')"
                />
                <x-field-error field="subject_id" id="assessment-subject-error" />
            </div>

            <div>
                <label for="assessment-name" class="block text-sm font-medium text-gray-700 soma-required">Assessment Name</label>
                <input id="assessment-name" type="text" wire:model="name" aria-required="true" @if ($errors->has('name')) aria-invalid="true" aria-describedby="assessment-name-error" @endif placeholder="e.g. Midterm Exam" class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                <x-field-error field="name" id="assessment-name-error" />
            </div>

            <div>
                <label for="assessment-type" class="block text-sm font-medium text-gray-700 soma-required">Type</label>
                <select id="assessment-type" wire:model="type" aria-required="true" @if ($errors->has('type')) aria-invalid="true" aria-describedby="assessment-type-error" @endif class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                    <option value="quiz">Quiz</option>
                    <option value="test">Test</option>
                    <option value="exam">Exam</option>
                    <option value="assignment">Assignment</option>
                    <option value="project">Project</option>
                </select>
                <x-field-error field="type" id="assessment-type-error" />
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label for="assessment-max-score" class="block text-sm font-medium text-gray-700 soma-required">Max Score</label>
                    <input id="assessment-max-score" type="number" wire:model="max_score" aria-required="true" @if ($errors->has('max_score')) aria-invalid="true" aria-describedby="assessment-max-score-error" @endif class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                    <x-field-error field="max_score" id="assessment-max-score-error" />
                </div>
                <div>
                    <label for="assessment-date" class="block text-sm font-medium text-gray-700 soma-required">Date</label>
                    <input id="assessment-date" type="date" wire:model="date" aria-required="true" @if ($errors->has('date')) aria-invalid="true" aria-describedby="assessment-date-error" @endif class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                    <x-field-error field="date" id="assessment-date-error" />
                </div>
            </div>

            <button type="submit" class="w-full bg-indigo-600 text-white py-2 rounded-md text-sm font-medium hover:bg-indigo-700">
                {{ $editingAssessmentId ? 'Update Assessment' : 'Create Assessment' }}
            </button>
        </form>
    </div>

    <!-- RIGHT COLUMN: Dynamic Area -->
    <div class="xl:col-span-2">

        <!-- STATE 1: The List View -->
        @if(!$selectedAssessment)
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Assessment</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Class / Subject</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Action</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse ($assessments as $assessment)
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-900">{{ $assessment->name }} (Max: {{ $assessment->max_score }})</div>
                                    <div class="text-xs text-gray-500 uppercase">{{ $assessment->type->value }} • {{ $assessment->date->format('M d, Y') }}</div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    {{ $assessment->schoolClass->name }} <br> {{ $assessment->subject->name }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                    <button wire:click="edit({{ $assessment->id }})" class="text-gray-600 hover:text-gray-900 mr-3">Edit</button>
                                    <button wire:click="confirmDelete({{ $assessment->id }})" class="text-red-600 hover:text-red-900 mr-3">Delete</button>
                                    <button wire:click="startGrading({{ $assessment->id }})" class="text-indigo-600 hover:text-indigo-900 font-bold">
                                        Grade →
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="px-6 py-4 text-center text-sm text-gray-500">No assessments found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="px-6 py-4 border-t border-gray-200">{{ $assessments->links() }}</div>
            </div>
        @endif

        <!-- STATE 2: The Grading View -->
        @if($selectedAssessment)
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
                <div class="p-4 bg-gray-50 border-b border-gray-200 flex justify-between items-center">
                    <div>
                        <h4 class="text-lg font-bold text-gray-800">Grading: {{ $selectedAssessment->name }}</h4>
                        <p class="text-sm text-gray-600">Max Score: {{ $selectedAssessment->max_score }}</p>
                    </div>
                    <button wire:click="cancelGrading" class="text-sm text-gray-500 hover:text-gray-800 underline">Cancel</button>
                </div>

                @if (session()->has('error'))
                    <div class="bg-red-50 text-red-700 p-3 m-4 rounded-md text-sm">{{ session('error') }}</div>
                @endif

                @if($students->isEmpty())
                    <div class="p-6 text-center text-gray-500">No students enrolled in this class.</div>
                @else
                    <form wire:submit="saveMarks" novalidate>
                        <table class="min-w-full divide-y divide-gray-200">
                            <tbody class="bg-white divide-y divide-gray-200">
                                @foreach ($students as $student)
                                    <tr>
                                        <td class="px-6 py-3 whitespace-nowrap">
                                            <div class="text-sm font-medium text-gray-900">{{ $student->name }}</div>
                                            <div class="text-xs text-gray-500">{{ $student->studentProfile?->admission_no }}</div>
                                        </td>
                                        <td class="px-6 py-3 whitespace-nowrap text-right">
                                            <input id="mark-{{ $student->id }}" type="number" wire:model="marks.{{ $student->id }}"
                                                step="0.01" min="0" max="{{ $selectedAssessment->max_score }}"
                                                placeholder="Score"
                                                @if ($errors->has('marks.'.$student->id)) aria-invalid="true" aria-describedby="mark-{{ $student->id }}-error" @endif
                                                class="w-32 rounded-md border-gray-300 text-sm text-right focus:border-indigo-500 focus:ring-indigo-500">
                                            <x-field-error :field="'marks.'.$student->id" :id="'mark-'.$student->id.'-error'" />
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>

                        <div class="p-4 border-t border-gray-200 flex justify-end bg-gray-50">
                            <button type="submit" class="bg-indigo-600 text-white py-2 px-6 rounded-md text-sm font-medium hover:bg-indigo-700">
                                Save All Marks
                            </button>
                        </div>
                    </form>
                @endif
            </div>
        @endif

    </div>

    @if($confirmingDeletionId)
        <div class="fixed inset-0 bg-gray-900/50 flex items-center justify-center z-50">
            <div class="bg-white rounded-lg shadow-xl p-6 max-w-sm w-full">
                <h3 class="text-lg font-medium text-gray-900 mb-2">Delete assessment?</h3>
                <p class="text-sm text-gray-500 mb-6">This permanently removes the assessment and all marks recorded against it.</p>
                <div class="flex justify-end space-x-3">
                    <button wire:click="cancelDelete" class="px-4 py-2 text-sm text-gray-600 hover:text-gray-900">Cancel</button>
                    <button wire:click="delete" class="px-4 py-2 text-sm bg-red-600 text-white rounded-md hover:bg-red-700">Delete</button>
                </div>
            </div>
        </div>
    @endif
</div>