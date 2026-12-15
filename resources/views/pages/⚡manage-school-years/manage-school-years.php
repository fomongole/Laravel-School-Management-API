<?php

use App\Livewire\Concerns\HasFormValidationMessages;
use App\Livewire\Concerns\HasSchoolSelector;
use App\Models\SchoolYear;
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

    public $name = '';

    public $start_date = '';

    public $end_date = '';

    public $is_active = false;

    public $editingYearId = null;

    public $confirmingDeletionId = null;

    protected function rules()
    {
        $schoolId = $this->schoolIdForValidation(
            $this->editingYearId ? SchoolYear::find($this->editingYearId)?->school_id : null
        );

        return [
            'name' => [
                'required', 'string', 'regex:'.SchoolYear::NAME_PATTERN,
                Rule::unique('school_years', 'name')
                    ->where('school_id', $schoolId)
                    ->ignore($this->editingYearId),
            ],
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'is_active' => 'boolean',
        ] + $this->schoolRules((bool) $this->editingYearId);
    }

    protected function validationAttributes(): array
    {
        return [
            'school_id' => 'school',
            'name' => 'school year',
            'start_date' => 'start date',
            'end_date' => 'end date',
            'is_active' => 'active status',
        ];
    }

    protected function customValidationMessages(): array
    {
        return [
            'name.regex' => 'Write the school year as two consecutive years, e.g. 2025/2026.',
        ];
    }

    /**
     * The input keeps a "YYYY/YYYY" template while typing ("2025/----"), so only a complete
     * label is canonicalized here. A complete 8-digit value (typed or pasted without the
     * slash) becomes "YYYY/YYYY"; an unfinished one is left exactly as typed.
     */
    public function updatedName(): void
    {
        $name = (string) $this->name;
        $digits = preg_replace('/\D/', '', $name) ?? '';

        if (strlen($digits) === 8) {
            $this->name = SchoolYear::normalizeName($name);
        }

        $this->resetValidation('name');
    }

    public function save(SchoolYearService $service)
    {
        $this->validate();

        try {
            if ($this->editingYearId) {
                $year = $service->find(SchoolYear::findOrFail($this->editingYearId), auth()->user());
                $service->update($year, $this->all(), auth()->user());
                session()->flash('message', 'School Year updated successfully.');
                $this->cancelEdit();
            } else {
                $service->create($this->all(), auth()->user());
                $this->reset(['name', 'start_date', 'end_date', 'is_active']);
                session()->flash('message', 'School Year created successfully.');
            }
        } catch (ValidationException $e) {
            foreach ($e->errors() as $field => $messages) {
                $this->addError($field, $messages[0]);
            }
        }
    }

    public function edit($id, SchoolYearService $service)
    {
        // The service enforces tenant access, so public Livewire calls stay scoped.
        $year = $service->find(SchoolYear::findOrFail($id), auth()->user());
        $this->editingYearId = $year->id;
        $this->name = $year->name;
        $this->start_date = $year->start_date->format('Y-m-d');
        $this->end_date = $year->end_date->format('Y-m-d');
        $this->is_active = (bool) $year->is_active;
    }

    public function cancelEdit()
    {
        $this->reset(['editingYearId', 'name', 'start_date', 'end_date', 'is_active']);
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

    public function delete(SchoolYearService $service)
    {
        $year = $service->find(SchoolYear::findOrFail($this->confirmingDeletionId), auth()->user());

        try {
            $service->delete($year, auth()->user());
            session()->flash('message', 'School Year deleted.');
        } catch (ValidationException $e) {
            // Refused because classes or enrollments still reference this year.
            session()->flash('error', $e->validator->errors()->first('school_year'));
        }

        $this->confirmingDeletionId = null;
    }

    public function render(SchoolYearService $service)
    {
        return $this->view([
            'schools' => $this->availableSchools(),
            // Reusing the Service to fetch the data
            'years' => $service->getForUser(auth()->user()),
        ]);
    }
};
