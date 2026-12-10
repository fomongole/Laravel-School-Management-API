<?php

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\WithPagination;
use App\Services\ParentService;
use App\Models\User;
use App\Enums\UserRole;
use Illuminate\Validation\Rule;

new #[Layout('layouts.admin')] class extends Component {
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

    protected function rules()
    {
        $schoolId = auth()->user()->role === UserRole::SUPER_ADMIN
            ? User::find($this->editingParentId)?->school_id
            : auth()->user()->school_id;

        $emailRule = $this->editingParentId
            ? 'required|email|unique:users,email,' . $this->editingParentId
            : 'required|email|unique:users,email';

        return [
            'name' => 'required|string|max:255',
            'email' => $emailRule,
            'password' => $this->editingParentId ? 'nullable|min:8' : 'required|min:8',
            'phone' => 'nullable|string|max:20',
            'occupation' => 'nullable|string|max:255',
            'relationship' => 'nullable|string|max:50',
            'student_ids' => 'array',
            'student_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('users', 'id')->where('school_id', $schoolId),
            ],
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
        } catch (\Illuminate\Validation\ValidationException $e) {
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

    public function confirmDelete($id) { $this->confirmingDeletionId = $id; }

    public function cancelDelete() { $this->confirmingDeletionId = null; }

    public function delete(ParentService $service)
    {
        $parent = $service->find(User::findOrFail($this->confirmingDeletionId), auth()->user());
        $service->delete($parent, auth()->user());
        $this->confirmingDeletionId = null;
        session()->flash('message', 'Parent deleted.');
    }

    public function render(ParentService $service)
    {
        $studentQuery = User::where('role', UserRole::STUDENT);
        if (auth()->user()->role !== UserRole::SUPER_ADMIN) {
            $studentQuery->where('school_id', auth()->user()->school_id);
        }

        return $this->view([
            'parents' => $service->getForUser(auth()->user()),
            'students' => $studentQuery->orderBy('name')->get(),
        ]);
    }
};
?>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
    <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200 h-fit {{ $editingParentId ? 'ring-2 ring-indigo-500' : '' }}">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-medium text-gray-900">{{ $editingParentId ? 'Edit Parent' : 'Onboard New Parent' }}</h3>
            @if($editingParentId)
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
                <div><label class="block text-sm font-medium text-gray-700">Password {{ $editingParentId ? '(Leave blank to keep)' : '' }}</label><input type="password" wire:model="password" class="mt-1 block w-full rounded-md border-gray-300 text-sm">@error('password') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror</div>
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div><label class="block text-sm font-medium text-gray-700">Phone</label><input type="text" wire:model="phone" class="mt-1 block w-full rounded-md border-gray-300 text-sm">@error('phone') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror</div>
                <div><label class="block text-sm font-medium text-gray-700">Relationship</label><input type="text" wire:model="relationship" class="mt-1 block w-full rounded-md border-gray-300 text-sm">@error('relationship') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror</div>
            </div>
            <div><label class="block text-sm font-medium text-gray-700">Occupation</label><input type="text" wire:model="occupation" class="mt-1 block w-full rounded-md border-gray-300 text-sm">@error('occupation') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror</div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Linked Students</label>
                <select wire:model="student_ids" multiple size="4" class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                    @foreach($students as $student)
                        <option value="{{ $student->id }}">{{ $student->name }} ({{ $student->studentProfile?->admission_no ?? 'No Adm No' }})</option>
                    @endforeach
                </select>
                <p class="text-xs text-gray-500 mt-1">Hold Ctrl/Cmd to select more than one.</p>
                @error('student_ids.*') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
            </div>

            <button type="submit" class="w-full bg-indigo-600 text-white py-2 rounded-md hover:bg-indigo-700 text-sm font-medium">
                {{ $editingParentId ? 'Update Parent' : 'Create Parent' }}
            </button>
        </form>
    </div>

    <div class="xl:col-span-2 bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Parent</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Children</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse ($parents as $parent)
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm font-medium text-gray-900">{{ $parent->name }}</div>
                            <div class="text-sm text-gray-500">{{ $parent->email }}</div>
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-500">
                            @forelse($parent->children as $child)
                                <div>{{ $child->name }}</div>
                            @empty
                                <span class="text-gray-400">None linked</span>
                            @endforelse
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                            <button wire:click="edit({{ $parent->id }})" class="text-indigo-600 hover:text-indigo-900 mr-3">Edit</button>
                            <button wire:click="confirmDelete({{ $parent->id }})" class="text-red-600 hover:text-red-900">Delete</button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="px-6 py-4 text-center text-sm text-gray-500">No parents found.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="px-6 py-4 border-t border-gray-200">{{ $parents->links() }}</div>
    </div>

    @if($confirmingDeletionId)
        <div class="fixed inset-0 bg-gray-900/50 flex items-center justify-center z-50">
            <div class="bg-white rounded-lg shadow-xl p-6 max-w-sm w-full">
                <h3 class="text-lg font-medium text-gray-900 mb-2">Delete parent?</h3>
                <p class="text-sm text-gray-500 mb-6">This permanently removes the parent account. Student records are not affected.</p>
                <div class="flex justify-end space-x-3">
                    <button wire:click="cancelDelete" class="px-4 py-2 text-sm text-gray-600 hover:text-gray-900">Cancel</button>
                    <button wire:click="delete" class="px-4 py-2 text-sm bg-red-600 text-white rounded-md hover:bg-red-700">Delete</button>
                </div>
            </div>
        </div>
    @endif
</div>
