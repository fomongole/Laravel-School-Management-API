<?php

use App\Enums\UserRole;
use App\Livewire\Concerns\HasFormValidationMessages;
use App\Livewire\Concerns\HasSchoolSelector;
use App\Models\User;
use App\Services\ParentService;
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

    public $phone = '';

    public $occupation = '';

    public $relationship = 'guardian';

    public $student_ids = [];

    public $editingParentId = null;

    public $confirmingDeletionId = null;

    /**
     * Linked students belong to a school, so picking a new school clears the stale links.
     */
    public function updatedSchoolId(): void
    {
        $this->student_ids = [];
        $this->resetValidation(['school_id', 'student_ids', 'student_ids.*']);
    }

    protected function rules()
    {
        $schoolId = $this->schoolIdForValidation(
            $this->editingParentId ? User::find($this->editingParentId)?->school_id : null
        );

        return [
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->editingParentId)],
            'password' => $this->editingParentId
                ? 'nullable|string|min:8|max:255'
                : 'required|string|min:8|max:255',
            'phone' => 'nullable|string|max:32',
            'occupation' => 'nullable|string|max:255',
            'relationship' => 'nullable|string|max:50',
            'student_ids' => 'array',
            'student_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('users', 'id')->where('school_id', $schoolId),
            ],
        ] + $this->schoolRules((bool) $this->editingParentId);
    }

    protected function validationAttributes(): array
    {
        return [
            'school_id' => 'school',
            'name' => 'full name',
            'email' => 'email address',
            'password' => 'password',
            'phone' => 'phone number',
            'occupation' => 'occupation',
            'relationship' => 'relationship',
            'student_ids.*' => 'linked student',
        ];
    }

    public function save(ParentService $service)
    {
        $this->validate();

        try {
            if ($this->editingParentId) {
                $parent = $service->find(User::findOrFail($this->editingParentId), auth()->user());
                $service->update($parent, $this->all(), auth()->user());
                session()->flash('message', 'Parent updated successfully.');
                $this->cancelEdit();
            } else {
                $service->create($this->all(), auth()->user());
                $this->reset(['name', 'email', 'password', 'phone', 'occupation', 'relationship', 'student_ids']);
                session()->flash('message', 'Parent onboarded successfully.');
            }
        } catch (ValidationException $e) {
            foreach ($e->errors() as $field => $messages) {
                $this->addError($field, $messages[0]);
            }
        }
    }

    public function edit($id, ParentService $service)
    {
        // The service enforces tenant access, so public Livewire calls stay scoped.
        $parent = $service->find(User::findOrFail($id), auth()->user());
        $this->editingParentId = $parent->id;
        // Keep the linked-student picker scoped to the parent's school for super-admins.
        $this->school_id = $parent->school_id;
        $this->name = $parent->name;
        $this->email = $parent->email;
        $this->phone = $parent->parentProfile?->phone;
        $this->occupation = $parent->parentProfile?->occupation;
        $this->relationship = $parent->parentProfile?->relationship ?? 'guardian';
        $this->student_ids = $parent->children->pluck('id')->map(fn ($id) => (string) $id)->toArray();
        $this->password = '';
    }

    public function cancelEdit()
    {
        $this->reset(['editingParentId', 'name', 'email', 'password', 'phone', 'occupation', 'relationship', 'student_ids']);
        $this->relationship = 'guardian';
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

    public function delete(ParentService $service)
    {
        $parent = $service->find(User::findOrFail($this->confirmingDeletionId), auth()->user());
        $service->delete($parent, auth()->user());
        $this->confirmingDeletionId = null;
        session()->flash('message', 'Parent deleted.');
    }

    public function render(ParentService $service)
    {
        // Linked students must come from the same school as the parent being created/edited.
        $studentQuery = User::where('role', UserRole::STUDENT);

        if ($this->isSuperAdmin()) {
            $studentQuery->when($this->school_id !== '', fn ($query) => $query->where('school_id', $this->school_id));
        } else {
            $studentQuery->where('school_id', auth()->user()->school_id);
        }

        return $this->view([
            'parents' => $service->getForUser(auth()->user()),
            'students' => $studentQuery->orderBy('name')->get(),
            'schools' => $this->availableSchools(),
        ]);
    }
};
