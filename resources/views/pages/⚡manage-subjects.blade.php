<?php

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\WithPagination;
use App\Services\SubjectService;
use App\Models\Subject;
use Illuminate\Validation\Rule;

new #[Layout('layouts.admin')] class extends Component {
    use WithPagination;

    public $name = '';
    public $code = '';

    public $editingSubjectId = null;
    public $confirmingDeletionId = null;

    protected function rules()
    {
        return [
            'name' => [
                'required', 'string', 'max:255',
                Rule::unique('subjects', 'name')
                    ->where('school_id', auth()->user()->school_id)
                    ->ignore($this->editingSubjectId),
            ],
            'code' => 'nullable|string|max:20',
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
        } catch (\Illuminate\Validation\ValidationException $e) {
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

    public function confirmDelete($id) { $this->confirmingDeletionId = $id; }

    public function cancelDelete() { $this->confirmingDeletionId = null; }

    public function delete(SubjectService $service)
    {
        $subject = $service->find(Subject::findOrFail($this->confirmingDeletionId), auth()->user());

        try {
            $service->delete($subject, auth()->user());
            session()->flash('message', 'Subject deleted.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            // Refused because assessments reference this subject.
            session()->flash('error', $e->validator->errors()->first('subject'));
        }

        $this->confirmingDeletionId = null;
    }

    public function render(SubjectService $service)
    {
        return $this->view(['subjects' => $service->getForUser(auth()->user())]);
    }
};
?>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
    <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200 h-fit {{ $editingSubjectId ? 'ring-2 ring-indigo-500' : '' }}">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-medium text-gray-900">{{ $editingSubjectId ? 'Edit Subject' : 'Add New Subject' }}</h3>
            @if($editingSubjectId)
                <button wire:click="cancelEdit" class="text-sm text-gray-500 hover:text-gray-800 underline">Cancel</button>
            @endif
        </div>

        @if (session()->has('message'))
            <div class="bg-green-50 text-green-700 p-3 rounded-md mb-4 text-sm">{{ session('message') }}</div>
        @endif
        @if (session()->has('error'))
            <div class="bg-red-50 text-red-700 p-3 rounded-md mb-4 text-sm">{{ session('error') }}</div>
        @endif

        <form wire:submit="save" class="space-y-4">
            <div>
                <label class="block text-sm font-medium text-gray-700">Subject Name</label>
                <input type="text" wire:model="name" class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                @error('name') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Code (Optional)</label>
                <input type="text" wire:model="code" class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                @error('code') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
            </div>

            <button type="submit" class="w-full bg-indigo-600 text-white py-2 rounded-md hover:bg-indigo-700 text-sm font-medium">
                {{ $editingSubjectId ? 'Update Subject' : 'Create Subject' }}
            </button>
        </form>
    </div>

    <div class="xl:col-span-2 bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Code</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse ($subjects as $subject)
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">{{ $subject->name }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $subject->code ?? '—' }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                            <button wire:click="edit({{ $subject->id }})" class="text-indigo-600 hover:text-indigo-900 mr-3">Edit</button>
                            <button wire:click="confirmDelete({{ $subject->id }})" class="text-red-600 hover:text-red-900">Delete</button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="px-6 py-4 text-center text-sm text-gray-500">No subjects found. Create one!</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="px-6 py-4 border-t border-gray-200">{{ $subjects->links() }}</div>
    </div>

    @if($confirmingDeletionId)
        <div class="fixed inset-0 bg-gray-900/50 flex items-center justify-center z-50">
            <div class="bg-white rounded-lg shadow-xl p-6 max-w-sm w-full">
                <h3 class="text-lg font-medium text-gray-900 mb-2">Delete subject?</h3>
                <p class="text-sm text-gray-500 mb-6">Subjects used by assessments cannot be deleted.</p>
                <div class="flex justify-end space-x-3">
                    <button wire:click="cancelDelete" class="px-4 py-2 text-sm text-gray-600 hover:text-gray-900">Cancel</button>
                    <button wire:click="delete" class="px-4 py-2 text-sm bg-red-600 text-white rounded-md hover:bg-red-700">Delete</button>
                </div>
            </div>
        </div>
    @endif
</div>
