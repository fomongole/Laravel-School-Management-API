<?php

use App\Livewire\Concerns\HasFormValidationMessages;
use App\Livewire\Concerns\HasSchoolSelector;
use App\Models\SchoolClass;
use App\Services\SchoolClassService;
use App\Services\SchoolYearService;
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

    public $school_year_id = '';

    public $name = '';

    public $editingClassId = null;

    public $confirmingDeletionId = null;

    /**
     * Academic years belong to a school, so picking a new school clears the stale year.
     */
    public function updatedSchoolId(): void
    {
        $this->school_year_id = '';
        $this->resetValidation('school_year_id');
    }

    protected function rules()
    {
        return [
            'school_year_id' => 'required|integer|exists:school_years,id',
            'name' => [
                'required', 'string', 'max:255',
                // A class name is unique within its school year.
                Rule::unique('school_classes', 'name')
                    ->where('school_year_id', $this->school_year_id)
                    ->ignore($this->editingClassId),
            ],
        ] + $this->schoolRules((bool) $this->editingClassId);
    }

    protected function validationAttributes(): array
    {
        return [
            'school_id' => 'school',
            'school_year_id' => 'academic year',
            'name' => 'class name',
        ];
    }

    public function save(SchoolClassService $service)
    {
        $this->validate();

        try {
            if ($this->editingClassId) {
                $class = $service->find(SchoolClass::findOrFail($this->editingClassId), auth()->user());
                $service->update($class, $this->all(), auth()->user());
                session()->flash('message', 'Class updated successfully.');
                $this->cancelEdit();
            } else {
                // REUSING THE API SERVICE
                $service->create($this->all(), auth()->user());
                $this->reset(['school_year_id', 'name']);
                session()->flash('message', 'Class created successfully.');
            }
        } catch (ValidationException $e) {
            foreach ($e->errors() as $field => $messages) {
                $this->addError($field, $messages[0]);
            }
        }
    }

    public function edit($id, SchoolClassService $service)
    {
        // The service enforces tenant access, so public Livewire calls stay scoped.
        $class = $service->find(SchoolClass::findOrFail($id), auth()->user());
        $this->editingClassId = $class->id;
        // Keep the year picker scoped to the class's school for super-admins.
        $this->school_id = $class->school_id;
        $this->school_year_id = $class->school_year_id;
        $this->name = $class->name;
    }

    public function cancelEdit()
    {
        $this->reset(['editingClassId', 'school_year_id', 'name']);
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

    public function delete(SchoolClassService $service)
    {
        $class = $service->find(SchoolClass::findOrFail($this->confirmingDeletionId), auth()->user());

        try {
            $service->delete($class, auth()->user());
            session()->flash('message', 'Class deleted.');
        } catch (ValidationException $e) {
            // Refused because enrollments or assessments still reference this class.
            session()->flash('error', $e->validator->errors()->first('school_class'));
        }

        $this->confirmingDeletionId = null;
    }

    public function render(SchoolClassService $classService, SchoolYearService $yearService)
    {
        // A school's years are only meaningful once the school is known: super-admins pick
        // one first, everyone else already belongs to one.
        $schoolYears = $this->isSuperAdmin() && $this->school_id === ''
            ? collect()
            : $yearService->getOptions(
                auth()->user(),
                $this->school_id !== '' ? (int) $this->school_id : null,
            );

        return $this->view([
            'classes' => $classService->getForUser(auth()->user()),
            'schools' => $this->availableSchools(),
            'schoolYears' => $schoolYears,
        ]);
    }
};
