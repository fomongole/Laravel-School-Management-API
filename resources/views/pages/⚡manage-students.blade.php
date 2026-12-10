<?php

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\WithPagination;
use App\Services\StudentService;
use App\Models\User;
use App\Enums\UserRole;
use Illuminate\Validation\Rule;

new #[Layout('layouts.admin')] class extends Component {
    use WithPagination;

    public $name = '';
    public $email = '';
    public $password = '';
    public $admission_no = '';
    public $date_of_birth = '';
    public $guardian_name = '';
    public $guardian_phone = '';

    public $editingStudentId = null;
    public $confirmingDeletionId = null;

    protected function rules()
    {
        // Admission numbers are unique per school, not globally.
        $schoolId = auth()->user()->role === UserRole::SUPER_ADMIN
            ? null
            : auth()->user()->school_id;
        $profileId = $this->editingStudentId
            ? User::with('studentProfile')->find($this->editingStudentId)?->studentProfile?->id
            : null;

        $admRule = Rule::unique('student_profiles', 'admission_no')
            ->where(fn ($query) => $schoolId ? $query->where('school_id', $schoolId) : $query)
            ->ignore($profileId);

        $emailRule = $this->editingStudentId
            ? 'required|email|unique:users,email,' . $this->editingStudentId
            : 'required|email|unique:users,email';

        return [
            'name' => 'required|string|max:255',
            'email' => $emailRule,
            'password' => $this->editingStudentId ? 'nullable|min:8' : 'required|min:8',
            'admission_no' => $admRule,
            'date_of_birth' => 'required|date',
            'guardian_name' => 'required|string',
            'guardian_phone' => 'required|string',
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
                $this->reset(['name', 'email', 'password', 'admission_no', 'date_of_birth', 'guardian_name', 'guardian_phone']);
                session()->flash('message', 'Student onboarded successfully.');
            }
        } catch (\Illuminate\Validation\ValidationException $e) {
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
        $this->name = $student->name;
        $this->email = $student->email;
        $this->admission_no = $student->studentProfile?->admission_no;
        $this->date_of_birth = $student->studentProfile?->date_of_birth?->format('Y-m-d');
        $this->guardian_name = $student->studentProfile?->guardian_name;
        $this->guardian_phone = $student->studentProfile?->guardian_phone;
        $this->password = ''; // Reset password field
    }

    public function cancelEdit()
    {
        $this->reset(['editingStudentId', 'name', 'email', 'password', 'admission_no', 'date_of_birth', 'guardian_name', 'guardian_phone']);
        $this->resetValidation();
    }

    public function confirmDelete($id) { $this->confirmingDeletionId = $id; }
    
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
        return $this->view(['students' => $service->getForUser(auth()->user())]);
    }
};
?>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
    <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200 h-fit {{ $editingStudentId ? 'ring-2 ring-indigo-500' : '' }}">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-medium text-gray-900">{{ $editingStudentId ? 'Edit Student' : 'Onboard New Student' }}</h3>
            @if($editingStudentId)
                <button wire:click="cancelEdit" class="text-sm text-gray-500 hover:text-gray-800 underline">Cancel</button>
            @endif
        </div>

        @if (session()->has('message'))
            <div class="bg-green-50 text-green-700 p-3 rounded-md mb-4 text-sm">{{ session('message') }}</div>
        @endif

        <form wire:submit="save" class="space-y-4">
            <!-- Inputs omitted for brevity, they are exactly the same as before -->
            <div><label class="block text-sm font-medium text-gray-700">Full Name</label><input type="text" wire:model="name" class="mt-1 block w-full rounded-md border-gray-300 text-sm">@error('name') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror</div>
            <div class="grid grid-cols-2 gap-4">
                <div><label class="block text-sm font-medium text-gray-700">Email</label><input type="email" wire:model="email" class="mt-1 block w-full rounded-md border-gray-300 text-sm">@error('email') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror</div>
                <div><label class="block text-sm font-medium text-gray-700">Password {{ $editingStudentId ? '(Leave blank to keep)' : '' }}</label><input type="password" wire:model="password" class="mt-1 block w-full rounded-md border-gray-300 text-sm">@error('password') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror</div>
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div><label class="block text-sm font-medium text-gray-700">Admission No</label><input type="text" wire:model="admission_no" class="mt-1 block w-full rounded-md border-gray-300 text-sm">@error('admission_no') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror</div>
                <div><label class="block text-sm font-medium text-gray-700">Date of Birth</label><input type="date" wire:model="date_of_birth" class="mt-1 block w-full rounded-md border-gray-300 text-sm">@error('date_of_birth') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror</div>
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div><label class="block text-sm font-medium text-gray-700">Guardian Name</label><input type="text" wire:model="guardian_name" class="mt-1 block w-full rounded-md border-gray-300 text-sm">@error('guardian_name') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror</div>
                <div><label class="block text-sm font-medium text-gray-700">Guardian Phone</label><input type="text" wire:model="guardian_phone" class="mt-1 block w-full rounded-md border-gray-300 text-sm">@error('guardian_phone') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror</div>
            </div>

            <button type="submit" class="w-full bg-indigo-600 text-white py-2 rounded-md hover:bg-indigo-700 text-sm font-medium">
                {{ $editingStudentId ? 'Update Student' : 'Create Student' }}
            </button>
        </form>
    </div>

    <div class="xl:col-span-2 bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Student</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Admission No</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse ($students as $student)
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm font-medium text-gray-900">{{ $student->name }}</div>
                            <div class="text-sm text-gray-500">{{ $student->email }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $student->studentProfile?->admission_no ?? 'N/A' }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                            <button wire:click="edit({{ $student->id }})" class="text-indigo-600 hover:text-indigo-900 mr-3">Edit</button>
                            <button wire:click="confirmDelete({{ $student->id }})" class="text-red-600 hover:text-red-900">Delete</button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="px-6 py-4 text-center text-sm text-gray-500">No students found.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="px-6 py-4 border-t border-gray-200">{{ $students->links() }}</div>
    </div>

    @if($confirmingDeletionId)
        <div class="fixed inset-0 bg-gray-900/50 flex items-center justify-center z-50">
            <div class="bg-white rounded-lg shadow-xl p-6 max-w-sm w-full">
                <h3 class="text-lg font-medium text-gray-900 mb-2">Delete student?</h3>
                <p class="text-sm text-gray-500 mb-6">This permanently removes the student account, profile, enrollments, marks and attendance history.</p>
                <div class="flex justify-end space-x-3">
                    <button wire:click="$set('confirmingDeletionId', null)" class="px-4 py-2 text-sm text-gray-600 hover:text-gray-900">Cancel</button>
                    <button wire:click="delete" class="px-4 py-2 text-sm bg-red-600 text-white rounded-md hover:bg-red-700">Delete</button>
                </div>
            </div>
        </div>
    @endif
</div>