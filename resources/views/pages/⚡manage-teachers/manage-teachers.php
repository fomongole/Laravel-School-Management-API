<?php

use App\Enums\UserRole;
use App\Livewire\Concerns\HasFormValidationMessages;
use App\Livewire\Concerns\HasSchoolSelector;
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
    use HasSchoolSelector;
    use WithPagination;

    public $name = '';

    public $email = '';

    public $password = '';

    /** Read-only employee number shown while editing; the system issues it on create. */
    public $editingEmployeeNo = null;

    public $hire_date = '';

    public $qualification = '';

    public $editingTeacherId = null;

    public $confirmingDeletionId = null;

    protected function rules()
    {
        // Employee numbers are issued by the school's own sequence, so they are not
        // validated from form input and cannot be edited.
        return [
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->editingTeacherId)],
            'password' => $this->editingTeacherId
                ? 'nullable|string|min:8|max:255'
                : 'required|string|min:8|max:255',
            'hire_date' => 'nullable|date',
            'qualification' => 'nullable|string|max:255',
        ] + $this->schoolRules((bool) $this->editingTeacherId);
    }

    protected function validationAttributes(): array
    {
        return [
            'school_id' => 'school',
            'name' => 'full name',
            'email' => 'email address',
            'password' => 'password',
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
                $this->reset(['name', 'email', 'password', 'hire_date', 'qualification']);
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
        $this->editingEmployeeNo = $teacher->teacherProfile?->employee_no;
        $this->name = $teacher->name;
        $this->email = $teacher->email;
        $this->hire_date = $teacher->teacherProfile?->hire_date?->format('Y-m-d');
        $this->qualification = $teacher->teacherProfile?->qualification;
        $this->password = ''; // Leave blank to keep the current password.
    }

    public function cancelEdit()
    {
        $this->reset(['editingTeacherId', 'editingEmployeeNo', 'name', 'email', 'password', 'hire_date', 'qualification']);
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
        return $this->view([
            'teachers' => $service->getForUser(auth()->user()),
            'schools' => $this->availableSchools(),
        ]);
    }
};
