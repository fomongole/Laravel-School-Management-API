<?php

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\WithPagination;
use App\Services\SchoolClassService;
use App\Services\SchoolYearService;

new #[Layout('layouts.admin')] class extends Component {
    use WithPagination;

    public $school_year_id = '';
    public $name = '';

    protected $rules = [
        'school_year_id' => 'required|exists:school_years,id',
        'name' => 'required|string|max:255',
    ];

    public function save(SchoolClassService $service)
    {
        $this->validate();

        try {
            // REUSING THE API SERVICE
            $service->create([
                'school_year_id' => $this->school_year_id,
                'name' => $this->name,
            ], auth()->user());

            $this->reset(['school_year_id', 'name']);
            session()->flash('message', 'Class created successfully.');

        } catch (\Illuminate\Validation\ValidationException $e) {
            foreach ($e->errors() as $field => $messages) {
                $this->addError($field, $messages[0]);
            }
        }
    }

    public function render(SchoolClassService $classService, SchoolYearService $yearService)
    {
        return $this->view([
            'classes' => $classService->getForUser(auth()->user()),
            'schoolYears' => $yearService->getForUser(auth()->user()),
        ]);
    }
};
?>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
    
    <!-- Create Form -->
    <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200 h-fit">
        <h3 class="text-lg font-medium text-gray-900 mb-4">Create New Class</h3>
        
        @if (session()->has('message'))
            <div class="bg-green-50 text-green-700 p-3 rounded-md mb-4 text-sm">{{ session('message') }}</div>
        @endif

        <form wire:submit="save" class="space-y-4">
            
            <div>
                <label class="block text-sm font-medium text-gray-700">Academic Year</label>
                <select wire:model="school_year_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                    <option value="">Select a Year...</option>
                    @foreach($schoolYears as $year)
                        <option value="{{ $year->id }}">{{ $year->name }}</option>
                    @endforeach
                </select>
                @error('school_year_id') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700">Class Name (e.g., Form 1A)</label>
                <input type="text" wire:model="name" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                @error('name') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
            </div>

            <button type="submit" class="w-full bg-indigo-600 text-white py-2 px-4 rounded-md hover:bg-indigo-700 text-sm font-medium">
                <span wire:loading.remove wire:target="save">Create Class</span>
                <span wire:loading wire:target="save">Creating...</span>
            </button>
        </form>
    </div>

    <!-- List View -->
    <div class="xl:col-span-2 bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Class Name</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Academic Year</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse ($classes as $class)
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                            {{ $class->name }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                            {{ $class->schoolYear->name ?? 'Unknown' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="2" class="px-6 py-4 text-center text-sm text-gray-500">No classes found. Create one!</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        <div class="px-6 py-4 border-t border-gray-200">
            {{ $classes->links() }}
        </div>
    </div>
</div>