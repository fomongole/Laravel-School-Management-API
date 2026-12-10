<?php

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\WithPagination;
use App\Services\AssessmentService;
use App\Services\MarkService;
use App\Services\SubjectService;
use App\Services\SchoolClassService;
use App\Models\Assessment;
use App\Models\User;
use App\Models\Mark;
use App\Enums\UserRole;

new #[Layout('layouts.admin')] class extends Component {
    use WithPagination;

    // Creation State
    public $school_class_id = '';
    public $subject_id = '';
    public $name = '';
    public $type = 'exam';
    public $max_score = 100;
    public $date = '';

    // Editing / Deletion State
    public $editingAssessmentId = null;
    public $confirmingDeletionId = null;

    // Grading State
    public $selectedAssessment = null;
    public $students = [];
    public $marks = []; // Array: [student_id => score]

    public function mount()
    {
        $this->date = now()->format('Y-m-d');
    }

    protected $rules = [
        'school_class_id' => 'required|exists:school_classes,id',
        'subject_id' => 'required|exists:subjects,id',
        'name' => 'required|string|max:255',
        'type' => 'required|string|in:quiz,test,exam,assignment,project',
        'max_score' => 'required|numeric|min:1',
        'date' => 'required|date',
    ];

    public function saveAssessment(AssessmentService $service)
    {
        $this->validate();

        try {
            if ($this->editingAssessmentId) {
                // The service enforces tenant access and refuses moves that would orphan marks.
                $assessment = $service->find(Assessment::findOrFail($this->editingAssessmentId), auth()->user());
                $service->update($assessment, [
                    'school_class_id' => $this->school_class_id,
                    'subject_id' => $this->subject_id,
                    'name' => $this->name,
                    'type' => $this->type,
                    'max_score' => $this->max_score,
                    'date' => $this->date,
                ], auth()->user());

                $this->reset(['school_class_id', 'subject_id', 'name', 'type', 'max_score', 'editingAssessmentId']);
                session()->flash('message', 'Assessment updated successfully.');
            } else {
                $service->create([
                    'school_class_id' => $this->school_class_id,
                    'subject_id' => $this->subject_id,
                    'name' => $this->name,
                    'type' => $this->type,
                    'max_score' => $this->max_score,
                    'date' => $this->date,
                ], auth()->user());

                $this->reset(['school_class_id', 'subject_id', 'name', 'type', 'max_score']);
                session()->flash('message', 'Assessment created successfully.');
            }
        } catch (\Illuminate\Validation\ValidationException $e) {
            foreach ($e->errors() as $field => $messages) {
                $this->addError($field, $messages[0]);
            }
        }
    }

    public function edit($id, AssessmentService $service)
    {
        // The service enforces tenant access, so public Livewire calls stay scoped.
        $assessment = $service->find(Assessment::findOrFail($id), auth()->user());
        $this->cancelGrading();
        $this->editingAssessmentId = $assessment->id;
        $this->school_class_id = $assessment->school_class_id;
        $this->subject_id = $assessment->subject_id;
        $this->name = $assessment->name;
        $this->type = $assessment->type->value;
        $this->max_score = $assessment->max_score;
        $this->date = $assessment->date->format('Y-m-d');
    }

    public function cancelEdit()
    {
        $this->reset(['editingAssessmentId', 'school_class_id', 'subject_id', 'name', 'type', 'max_score']);
        $this->type = 'exam';
        $this->max_score = 100;
        $this->date = now()->format('Y-m-d');
        $this->resetValidation();
    }

    public function confirmDelete($id) { $this->confirmingDeletionId = $id; }

    public function cancelDelete() { $this->confirmingDeletionId = null; }

    public function delete(AssessmentService $service)
    {
        $assessment = $service->find(Assessment::findOrFail($this->confirmingDeletionId), auth()->user());
        $service->delete($assessment, auth()->user());
        $this->confirmingDeletionId = null;
        session()->flash('message', 'Assessment deleted.');
    }

    public function startGrading($assessmentId)
    {
        // Scope the lookup to the tenant: public Livewire methods can be invoked from the client.
        $query = Assessment::query();
        if (auth()->user()->role !== UserRole::SUPER_ADMIN) {
            $query->where('school_id', auth()->user()->school_id);
        }
        $this->selectedAssessment = $query->findOrFail($assessmentId);
        
        // Fetch students enrolled in the assessment's class
        $this->students = User::where('role', UserRole::STUDENT)
            ->whereHas('enrollments', function ($query) {
                $query->where('school_class_id', $this->selectedAssessment->school_class_id);
            })
            ->orderBy('name')
            ->get();

        // Fetch existing marks
        $existingMarks = Mark::where('assessment_id', $this->selectedAssessment->id)
            ->pluck('score', 'student_id');

        // Populate the array with existing marks or empty string
        $this->marks = [];
        foreach ($this->students as $student) {
            $this->marks[$student->id] = isset($existingMarks[$student->id]) 
                ? $existingMarks[$student->id] 
                : '';
        }
    }

    public function saveMarks(MarkService $service)
    {
        $records = [];
        foreach ($this->marks as $studentId => $score) {
            if ($score !== '' && $score !== null) {
                $records[] = [
                    'student_id' => $studentId,
                    'score' => (float) $score
                ];
            }
        }

        if (empty($records)) return;

        try {
            $service->storeBulk([
                'assessment_id' => $this->selectedAssessment->id,
                'marks' => $records
            ], auth()->user());

            session()->flash('message', 'Marks saved successfully.');
            $this->selectedAssessment = null; // Return to list view
            $this->reset(['students', 'marks']);

        } catch (\Illuminate\Validation\ValidationException $e) {
            // Catches the "score exceeds max_score" error from our Service!
            session()->flash('error', $e->validator->errors()->first());
        }
    }

    public function cancelGrading()
    {
        $this->selectedAssessment = null;
        $this->reset(['students', 'marks']);
    }

    public function render(AssessmentService $assessmentService, SchoolClassService $classService, SubjectService $subjectService)
    {
        return $this->view([
            'assessments' => $assessmentService->getForUser(auth()->user()),
            'classes' => $classService->getForUser(auth()->user()),
            'subjects' => $subjectService->getForUser(auth()->user()),
        ]);
    }
};
?>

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

        <form wire:submit="saveAssessment" class="space-y-4">
            <div>
                <label class="block text-sm font-medium text-gray-700">Class</label>
                <select wire:model="school_class_id" class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                    <option value="">Select Class...</option>
                    @foreach($classes as $class)
                        <option value="{{ $class->id }}">{{ $class->name }}</option>
                    @endforeach
                </select>
                @error('school_class_id') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700">Subject</label>
                <select wire:model="subject_id" class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                    <option value="">Select Subject...</option>
                    @foreach($subjects as $subject)
                        <option value="{{ $subject->id }}">{{ $subject->name }}</option>
                    @endforeach
                </select>
                @error('subject_id') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700">Assessment Name</label>
                <input type="text" wire:model="name" placeholder="e.g. Midterm Exam" class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                @error('name') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700">Type</label>
                <select wire:model="type" class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                    <option value="quiz">Quiz</option>
                    <option value="test">Test</option>
                    <option value="exam">Exam</option>
                    <option value="assignment">Assignment</option>
                    <option value="project">Project</option>
                </select>
                @error('type') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700">Max Score</label>
                    <input type="number" wire:model="max_score" class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                    @error('max_score') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Date</label>
                    <input type="date" wire:model="date" class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                    @error('date') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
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
                    <table class="min-w-full divide-y divide-gray-200">
                        <tbody class="bg-white divide-y divide-gray-200">
                            @foreach ($students as $index => $student)
                                <tr>
                                    <td class="px-6 py-3 whitespace-nowrap">
                                        <div class="text-sm font-medium text-gray-900">{{ $student->name }}</div>
                                        <div class="text-xs text-gray-500">{{ $student->studentProfile?->admission_no }}</div>
                                    </td>
                                    <td class="px-6 py-3 whitespace-nowrap text-right">
                                        <input type="number" wire:model="marks.{{ $student->id }}" 
                                            step="0.01" min="0" max="{{ $selectedAssessment->max_score }}"
                                            placeholder="Score"
                                            class="w-32 rounded-md border-gray-300 text-sm text-right focus:border-indigo-500 focus:ring-indigo-500">
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    
                    <div class="p-4 border-t border-gray-200 flex justify-end bg-gray-50">
                        <button wire:click="saveMarks" class="bg-indigo-600 text-white py-2 px-6 rounded-md text-sm font-medium hover:bg-indigo-700">
                            Save All Marks
                        </button>
                    </div>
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