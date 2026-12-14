<?php

use App\Enums\UserRole;
use App\Livewire\Concerns\HasFormValidationMessages;
use App\Models\User;
use App\Services\TeacherService;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts.admin')] class extends Component
{
    use HasFormValidationMessages;
    use WithPagination;

    public $name = '';

    public $email = '';

    public $password = '';

    public $employee_no = '';

    public $hire_date = '';

    public $qualification = '';

    public $editingTeacherId = null;

    public $confirmingDeletionId = null;

    protected function rules()
    {
        // Employee numbers are unique per school, not globally.
        $schoolId = auth()->user()->role === UserRole::SUPER_ADMIN
            ? User::find($this->editingTeacherId)?->school_id
            : auth()->user()->school_id;
        $profileId = $this->editingTeacherId
            ? User::with('teacherProfile')->find($this->editingTeacherId)?->teacherProfile?->id
            : null;

        $employeeRule = Rule::unique('teacher_profiles', 'employee_no')
            ->where(fn ($query) => $schoolId ? $query->where('school_id', $schoolId) : $query)
            ->ignore($profileId);

        return [
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->editingTeacherId)],
            'password' => $this->editingTeacherId
                ? 'nullable|string|min:8|max:255'
                : 'required|string|min:8|max:255',
            'employee_no' => ['required', 'string', 'max:255', $employeeRule],
            'hire_date' => 'nullable|date',
            'qualification' => 'nullable|string|max:255',
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'name' => 'full name',
            'email' => 'email address',
            'password' => 'password',
            'employee_no' => 'employee number',
            'hire_date' => 'hire date',
            'qualification' => 'qualification',
        ];
    }

    public function save(TeacherService $service)
    {
        $this->validate();

        try {
            if ($this->editingTeacherId) {
                $teacher = $service->find(User::findOrFail($this->editingTeacherId), auth()->user());
                $service->update($teacher, $this->all(), auth()->user());
                session()->flash('message', 'Teacher updated successfully.');
                $this->cancelEdit();
            } else {
                $service->create($this->all(), auth()->user());
                $this->reset(['name', 'email', 'password', 'employee_no', 'hire_date', 'qualification']);
                session()->flash('message', 'Teacher onboarded successfully.');
            }
        } catch (ValidationException $e) {
            foreach ($e->errors() as $field => $messages) {
                $this->addError($field, $messages[0]);
            }
        }
    }

    public function edit($id, TeacherService $service)
    {
        // Public Livewire methods are callable from the browser: the service scopes the
        // lookup to the tenant so a crafted id cannot load another school's teacher.
        $teacher = $service->find(User::findOrFail($id), auth()->user());
        $this->editingTeacherId = $teacher->id;
        $this->name = $teacher->name;
        $this->email = $teacher->email;
        $this->employee_no = $teacher->teacherProfile?->employee_no;
        $this->hire_date = $teacher->teacherProfile?->hire_date?->format('Y-m-d');
        $this->qualification = $teacher->teacherProfile?->qualification;
        $this->password = ''; // Leave blank to keep the current password.
    }

    public function cancelEdit()
    {
        $this->reset(['editingTeacherId', 'name', 'email', 'password', 'employee_no', 'hire_date', 'qualification']);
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

    public function delete(TeacherService $service)
    {
        $teacher = $service->find(User::findOrFail($this->confirmingDeletionId), auth()->user());
        $service->delete($teacher, auth()->user());
        $this->confirmingDeletionId = null;
        session()->flash('message', 'Teacher deleted.');
    }

    public function render(TeacherService $service)
    {
        return $this->view(['teachers' => $service->getForUser(auth()->user())]);
    }
};
