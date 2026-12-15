<?php

use App\Livewire\Concerns\HasFormValidationMessages;
use App\Livewire\Concerns\HasSchoolSelector;
use App\Models\Subject;
use App\Services\SubjectService;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts.admin')] class extends Component
{
    use HasFormValidationMessages;
    use HasSchoolSelector;
    use WithPagination;

    public $name = '';

    public $code = '';

    public $editingSubjectId = null;

    public $confirmingDeletionId = null;

    protected function rules()
    {
        $schoolId = $this->schoolIdForValidation(
            $this->editingSubjectId ? Subject::find($this->editingSubjectId)?->school_id : null
        );

        return [
            'name' => [
                'required', 'string', 'max:255',
                Rule::unique('subjects', 'name')
                    ->where('school_id', $schoolId)
                    ->ignore($this->editingSubjectId),
            ],
            'code' => 'nullable|string|max:20',
        ] + $this->schoolRules((bool) $this->editingSubjectId);
    }

    protected function validationAttributes(): array
    {
        return [
            'school_id' => 'school',
            'name' => 'subject name',
            'code' => 'subject code',
        ];
    }

    public function save(SubjectService $service)
    {
        $this->validate();

        try {
            if ($this->editingSubjectId) {
                $subject = $service->find(Subject::findOrFail($this->editingSubjectId), auth()->user());
                $service->update($subject, $this->all(), auth()->user());
                session()->flash('message', 'Subject updated successfully.');
                $this->cancelEdit();
            } else {
                $service->create($this->all(), auth()->user());
                $this->reset(['name', 'code']);
                session()->flash('message', 'Subject created successfully.');
            }
        } catch (ValidationException $e) {
            foreach ($e->errors() as $field => $messages) {
                $this->addError($field, $messages[0]);
            }
        }
    }

    public function edit($id, SubjectService $service)
    {
        // The service enforces tenant access, so public Livewire calls stay scoped.
        $subject = $service->find(Subject::findOrFail($id), auth()->user());
        $this->editingSubjectId = $subject->id;
        $this->name = $subject->name;
        $this->code = $subject->code;
    }

    public function cancelEdit()
    {
        $this->reset(['editingSubjectId', 'name', 'code']);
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

    public function delete(SubjectService $service)
    {
        $subject = $service->find(Subject::findOrFail($this->confirmingDeletionId), auth()->user());

        try {
            $service->delete($subject, auth()->user());
            session()->flash('message', 'Subject deleted.');
        } catch (ValidationException $e) {
            // Refused because assessments reference this subject.
            session()->flash('error', $e->validator->errors()->first('subject'));
        }

        $this->confirmingDeletionId = null;
    }

    public function render(SubjectService $service)
    {
        return $this->view([
            'subjects' => $service->getForUser(auth()->user()),
            'schools' => $this->availableSchools(),
        ]);
    }
};
