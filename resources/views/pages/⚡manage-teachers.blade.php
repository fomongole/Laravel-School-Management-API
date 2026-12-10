<?php

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\WithPagination;
use App\Services\TeacherService;
use App\Models\User;
use App\Enums\UserRole;
use Illuminate\Validation\Rule;

new #[Layout('layouts.admin')] class extends Component {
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

        $emailRule = $this->editingTeacherId
            ? 'required|email|unique:users,email,' . $this->editingTeacherId
            : 'required|email|unique:users,email';

        return [
            'name' => 'required|string|max:255',
            'email' => $emailRule,
            'password' => $this->editingTeacherId ? 'nullable|min:8' : 'required|min:8',
            'employee_no' => $employeeRule,
            'hire_date' => 'nullable|date',
            'qualification' => 'nullable|string|max:255',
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
        } catch (\Illuminate\Validation\ValidationException $e) {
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

    public function confirmDelete($id) { $this->confirmingDeletionId = $id; }

    public function cancelDelete() { $this->confirmingDeletionId = null; }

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
?>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
    <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200 h-fit {{ $editingTeacherId ? 'ring-2 ring-indigo-500' : '' }}">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-medium text-gray-900">{{ $editingTeacherId ? 'Edit Teacher' : 'Onboard New Teacher' }}</h3>
            @if($editingTeacherId)
                <button wire:click="cancelEdit" class="text-sm text-gray-500 hover:text-gray-800 underline">Cancel</button>
            @endif
        </div>

        @if (session()->has('message'))
            <div class="bg-green-50 text-green-700 p-3 rounded-md mb-4 text-sm">{{ session('message') }}</div>
        @endif

        <form wire:submit="save" class="space-y-4">
            <div><label class="block text-sm font-medium text-gray-700">Full Name</label><input type="text" wire:model="name" class="mt-1 block w-full rounded-md border-gray-300 text-sm">@error('name') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror</div>
            <div class="grid grid-cols-2 gap-4">
                <div><label class="block text-sm font-medium text-gray-700">Email</label><input type="email" wire:model="email" class="mt-1 block w-full rounded-md border-gray-300 text-sm">@error('email') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror</div>
                <div><label class="block text-sm font-medium text-gray-700">Password {{ $editingTeacherId ? '(Leave blank to keep)' : '' }}</label><input type="password" wire:model="password" class="mt-1 block w-full rounded-md border-gray-300 text-sm">@error('password') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror</div>
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div><label class="block text-sm font-medium text-gray-700">Employee No</label><input type="text" wire:model="employee_no" class="mt-1 block w-full rounded-md border-gray-300 text-sm">@error('employee_no') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror</div>
                <div><label class="block text-sm font-medium text-gray-700">Hire Date</label><input type="date" wire:model="hire_date" class="mt-1 block w-full rounded-md border-gray-300 text-sm">@error('hire_date') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror</div>
            </div>
            <div><label class="block text-sm font-medium text-gray-700">Qualification</label><input type="text" wire:model="qualification" class="mt-1 block w-full rounded-md border-gray-300 text-sm">@error('qualification') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror</div>

            <button type="submit" class="w-full bg-indigo-600 text-white py-2 rounded-md hover:bg-indigo-700 text-sm font-medium">
                {{ $editingTeacherId ? 'Update Teacher' : 'Create Teacher' }}
            </button>
        </form>
    </div>

    <div class="xl:col-span-2 bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Teacher</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Employee No</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse ($teachers as $teacher)
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm font-medium text-gray-900">{{ $teacher->name }}</div>
                            <div class="text-sm text-gray-500">{{ $teacher->email }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $teacher->teacherProfile?->employee_no ?? 'N/A' }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                            <button wire:click="edit({{ $teacher->id }})" class="text-indigo-600 hover:text-indigo-900 mr-3">Edit</button>
                            <button wire:click="confirmDelete({{ $teacher->id }})" class="text-red-600 hover:text-red-900">Delete</button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="px-6 py-4 text-center text-sm text-gray-500">No teachers found.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="px-6 py-4 border-t border-gray-200">{{ $teachers->links() }}</div>
    </div>

    @if($confirmingDeletionId)
        <div class="fixed inset-0 bg-gray-900/50 flex items-center justify-center z-50">
            <div class="bg-white rounded-lg shadow-xl p-6 max-w-sm w-full">
                <h3 class="text-lg font-medium text-gray-900 mb-2">Delete teacher?</h3>
                <p class="text-sm text-gray-500 mb-6">This permanently removes the teacher account and profile.</p>
                <div class="flex justify-end space-x-3">
                    <button wire:click="cancelDelete" class="px-4 py-2 text-sm text-gray-600 hover:text-gray-900">Cancel</button>
                    <button wire:click="delete" class="px-4 py-2 text-sm bg-red-600 text-white rounded-md hover:bg-red-700">Delete</button>
                </div>
            </div>
        </div>
    @endif
</div>
