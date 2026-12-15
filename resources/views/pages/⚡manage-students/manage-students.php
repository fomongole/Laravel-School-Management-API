<?php

use App\Enums\UserRole;
use App\Livewire\Concerns\HasFormValidationMessages;
use App\Livewire\Concerns\HasSchoolSelector;
use App\Models\User;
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

    public $guardian_name = '';

    public $guardian_phone = '';

    public $editingStudentId = null;

    public $confirmingDeletionId = null;

    protected function rules()
    {
        // Admission numbers are issued by the school's own sequence, so they are not
        // validated from form input and cannot be edited.
        return [
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->editingStudentId)],
            'password' => $this->editingStudentId
                ? 'nullable|string|min:8|max:255'
                : 'required|string|min:8|max:255',
            'date_of_birth' => 'required|date',
            'guardian_name' => 'required|string|max:255',
            'guardian_phone' => 'required|string|max:32',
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
            'guardian_name' => 'guardian name',
            'guardian_phone' => 'guardian phone number',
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
                $this->reset(['name', 'email', 'password', 'date_of_birth', 'guardian_name', 'guardian_phone']);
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
        $query = User::with('studentProfile');
        if (auth()->user()->role !== UserRole::SUPER_ADMIN) {
            $query->where('school_id', auth()->user()->school_id);
        }
        $student = $query->findOrFail($id);
        $this->editingStudentId = $id;
        $this->editingAdmissionNo = $student->studentProfile?->admission_no;
        $this->name = $student->name;
        $this->email = $student->email;
        $this->date_of_birth = $student->studentProfile?->date_of_birth?->format('Y-m-d');
        $this->guardian_name = $student->studentProfile?->guardian_name;
        $this->guardian_phone = $student->studentProfile?->guardian_phone;
        $this->password = ''; // Reset password field
    }

    public function cancelEdit()
    {
        $this->reset(['editingStudentId', 'editingAdmissionNo', 'name', 'email', 'password', 'date_of_birth', 'guardian_name', 'guardian_phone']);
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

    public function render(StudentService $service)
    {
        return $this->view([
            'students' => $service->getForUser(auth()->user()),
            'schools' => $this->availableSchools(),
        ]);
    }
};
