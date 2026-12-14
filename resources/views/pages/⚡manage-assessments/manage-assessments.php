<?php

use App\Enums\UserRole;
use App\Models\Assessment;
use App\Models\Mark;
use App\Models\User;
use App\Services\AssessmentService;
use App\Services\MarkService;
use App\Services\SchoolClassService;
use App\Services\SubjectService;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts.admin')] class extends Component
{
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
        } catch (ValidationException $e) {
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

    public function confirmDelete($id)
    {
        $this->confirmingDeletionId = $id;
    }

    public function cancelDelete()
    {
        $this->confirmingDeletionId = null;
    }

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
                    'score' => (float) $score,
                ];
            }
        }

        if (empty($records)) {
            return;
        }

        try {
            $service->storeBulk([
                'assessment_id' => $this->selectedAssessment->id,
                'marks' => $records,
            ], auth()->user());

            session()->flash('message', 'Marks saved successfully.');
            $this->selectedAssessment = null; // Return to list view
            $this->reset(['students', 'marks']);

        } catch (ValidationException $e) {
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
