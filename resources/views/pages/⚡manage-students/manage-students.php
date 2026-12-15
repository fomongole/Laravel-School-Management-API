<?php

use App\Enums\UserRole;
use App\Livewire\Concerns\HasFormValidationMessages;
use App\Livewire\Concerns\HasSchoolSelector;
use App\Models\User;
use App\Services\ParentService;
use App\Services\StudentService;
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

    public $email = '';

    public $password = '';

    /** Read-only admission number shown while editing; the system issues it on create. */
    public $editingAdmissionNo = null;

    public $date_of_birth = '';

    /** Parent the student belongs to; their contact details are the guardian contact. */
    public $parent_id = '';

    public $editingStudentId = null;

    public $confirmingDeletionId = null;

    /**
     * Parents belong to a school, so picking a new school clears a link from the old one.
     */
    public function updatedSchoolId(): void
    {
        $this->parent_id = '';
        $this->resetValidation(['school_id', 'parent_id']);
    }

    protected function rules()
    {
        $schoolId = $this->schoolIdForValidation(
            $this->editingStudentId ? User::find($this->editingStudentId)?->school_id : null
        );

        $parentRule = Rule::exists('users', 'id')->where('role', UserRole::PARENT->value);

        if ($schoolId !== null) {
            $parentRule->where('school_id', $schoolId);
        }

        // Admission numbers are issued by the school's own sequence, so they are not
        // validated from form input and cannot be edited.
        return [
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->editingStudentId)],
            'password' => $this->editingStudentId
                ? 'nullable|string|min:8|max:255'
                : 'required|string|min:8|max:255',
            'date_of_birth' => 'required|date',
            'parent_id' => ['required', 'integer', $parentRule],
        ] + $this->schoolRules((bool) $this->editingStudentId);
    }

    protected function validationAttributes(): array
    {
        return [
            'school_id' => 'school',
            'name' => 'full name',
            'email' => 'email address',
            'password' => 'password',
            'date_of_birth' => 'date of birth',
            'parent_id' => 'parent',
        ];
    }

    public function save(StudentService $service)
    {
        $this->validate();

        try {
            if ($this->editingStudentId) {
                $query = User::query();
                if (auth()->user()->role !== UserRole::SUPER_ADMIN) {
                    $query->where('school_id', auth()->user()->school_id);
                }
                $student = $query->findOrFail($this->editingStudentId);
                $service->update($student, $this->all(), auth()->user());
                session()->flash('message', 'Student updated successfully.');
                $this->cancelEdit();
            } else {
                $service->create($this->all(), auth()->user());
                $this->reset(['name', 'email', 'password', 'date_of_birth', 'parent_id']);
                session()->flash('message', 'Student onboarded successfully.');
            }
        } catch (ValidationException $e) {
            foreach ($e->errors() as $field => $messages) {
                $this->addError($field, $messages[0]);
            }
        }
    }

    public function edit($id)
    {
        // Public Livewire methods are callable from the browser: scope the lookup to the
        // tenant so a crafted payload cannot load another school's student into state.
        $query = User::with(['studentProfile', 'parents']);
        if (auth()->user()->role !== UserRole::SUPER_ADMIN) {
            $query->where('school_id', auth()->user()->school_id);
        }
        $student = $query->findOrFail($id);
        $this->editingStudentId = $id;
        $this->editingAdmissionNo = $student->studentProfile?->admission_no;
        $this->name = $student->name;
        $this->email = $student->email;
        $this->date_of_birth = $student->studentProfile?->date_of_birth?->format('Y-m-d');
        $this->parent_id = (string) ($student->parents->first()?->id ?? '');
        $this->password = ''; // Reset password field
    }

    public function cancelEdit()
    {
        $this->reset(['editingStudentId', 'editingAdmissionNo', 'name', 'email', 'password', 'date_of_birth', 'parent_id']);
        $this->resetValidation();
    }

    public function confirmDelete($id)
    {
        $this->confirmingDeletionId = $id;
    }

    public function delete(StudentService $service)
    {
        $query = User::query();
        if (auth()->user()->role !== UserRole::SUPER_ADMIN) {
            $query->where('school_id', auth()->user()->school_id);
        }
        $student = $query->findOrFail($this->confirmingDeletionId);
        $service->delete($student, auth()->user());
        $this->confirmingDeletionId = null;
        session()->flash('message', 'Student deleted.');
    }

    public function render(StudentService $service, ParentService $parentService)
    {
        // Parents follow the student's school: a super-admin picks the school first,
        // everyone else already belongs to one. Keeping the picker empty until then
        // avoids offering another school's parents.
        $schoolId = $this->schoolIdForValidation(
            $this->editingStudentId ? User::find($this->editingStudentId)?->school_id : null
        );

        return $this->view([
            'students' => $service->getForUser(auth()->user()),
            'schools' => $this->availableSchools(),
            'parents' => $schoolId === null ? collect() : $parentService->getOptions(auth()->user(), $schoolId),
        ]);
    }
};
