<?php

use Livewire\Component;
use Livewire\Attributes\Layout;
use App\Services\AttendanceService;
use App\Services\SchoolClassService;
use App\Models\User;
use App\Models\AttendanceRecord;
use App\Enums\UserRole;
use App\Enums\AttendanceStatus;

new #[Layout('layouts.admin')] class extends Component {
    
    public $date;
    public $school_class_id = '';
    public $attendance = []; // Array to hold [student_id => status]
    public $students = [];

    public function mount()
    {
        // Default to today's date
        $this->date = now()->format('Y-m-d');
    }

    // Automatically fires when the Class dropdown changes
    public function updatedSchoolClassId()
    {
        $this->loadStudents();
    }

    // Automatically fires when the Date changes
    public function updatedDate()
    {
        $this->loadStudents();
    }

    public function loadStudents()
    {
        if (!$this->school_class_id || !$this->date) {
            $this->students = [];
            $this->attendance = [];
            return;
        }

        // 1. Fetch students enrolled in this class
        $this->students = User::where('role', UserRole::STUDENT)
            ->whereHas('enrollments', function ($query) {
                $query->where('school_class_id', $this->school_class_id);
            })
            ->orderBy('name')
            ->get();

        // 2. Check if attendance already exists for this date & class
        $existing = AttendanceRecord::where('school_class_id', $this->school_class_id)
            ->whereDate('date', $this->date)
            ->pluck('status', 'student_id');

        // 3. Build the attendance array, defaulting to 'present' if not set
        $this->attendance = [];
        foreach ($this->students as $student) {
            $status = isset($existing[$student->id]) 
                ? $existing[$student->id]->value 
                : AttendanceStatus::PRESENT->value;
                
            $this->attendance[$student->id] = $status;
        }
    }

    public function markAll($status)
    {
        foreach ($this->attendance as $studentId => $currentStatus) {
            $this->attendance[$studentId] = $status;
        }
    }

    public function save(AttendanceService $service)
    {
        if (empty($this->attendance) || !$this->school_class_id) return;

        try {
            $records = [];
            foreach ($this->attendance as $studentId => $status) {
                $records[] = [
                    'student_id' => $studentId,
                    'status' => $status
                ];
            }

            // REUSING THE EXACT SAME API SERVICE
            $service->markBulk([
                'school_class_id' => $this->school_class_id,
                'date' => $this->date,
                'records' => $records,
            ], auth()->user());

            session()->flash('message', 'Attendance saved successfully.');

        } catch (\Exception $e) {
            session()->flash('error', 'Error saving attendance: ' . $e->getMessage());
        }
    }

    public function render(SchoolClassService $classService)
    {
        return $this->view([
            'classes' => $classService->getForUser(auth()->user()),
        ]);
    }
};
?>

<div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200">
    <h3 class="text-lg font-medium text-gray-900 mb-4">Mark Daily Attendance</h3>

    @if (session()->has('message'))
        <div class="bg-green-50 text-green-700 p-3 rounded-md mb-4 text-sm">{{ session('message') }}</div>
    @endif
    @if (session()->has('error'))
        <div class="bg-red-50 text-red-700 p-3 rounded-md mb-4 text-sm">{{ session('error') }}</div>
    @endif

    <!-- Filters -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
        <div>
            <label class="block text-sm font-medium text-gray-700">Date</label>
            <input type="date" wire:model.live="date" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700">Class</label>
            <select wire:model.live="school_class_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                <option value="">Select a Class...</option>
                @foreach($classes as $class)
                    <option value="{{ $class->id }}">{{ $class->name }} ({{ $class->schoolYear->name ?? '' }})</option>
                @endforeach
            </select>
        </div>
    </div>

    @if(!empty($students))
        <!-- Bulk Actions -->
        <div class="flex space-x-2 mb-4">
            <button wire:click="markAll('present')" type="button" class="px-3 py-1 bg-green-100 text-green-800 rounded-md text-sm font-medium hover:bg-green-200">Mark All Present</button>
            <button wire:click="markAll('absent')" type="button" class="px-3 py-1 bg-red-100 text-red-800 rounded-md text-sm font-medium hover:bg-red-200">Mark All Absent</button>
        </div>

        <!-- Student List -->
        <div class="border border-gray-200 rounded-lg overflow-hidden">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Student</th>
                        <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @foreach ($students as $student)
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900">{{ $student->name }}</div>
                                <div class="text-sm text-gray-500">{{ $student->studentProfile?->admission_no ?? 'No Adm No' }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                <div class="flex justify-center space-x-4">
                                    @foreach(\App\Enums\AttendanceStatus::cases() as $status)
                                        <label class="inline-flex items-center">
                                            <input type="radio" wire:model="attendance.{{ $student->id }}" value="{{ $status->value }}" class="form-radio text-indigo-600 focus:ring-indigo-500">
                                            <span class="ml-2 text-sm text-gray-700 capitalize">{{ $status->value }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-6 flex justify-end">
            <button wire:click="save" wire:loading.attr="disabled" class="bg-indigo-600 text-white py-2 px-6 rounded-md hover:bg-indigo-700 text-sm font-medium">
                <span wire:loading.remove wire:target="save">Save Attendance</span>
                <span wire:loading wire:target="save">Saving...</span>
            </button>
        </div>
    @elseif($school_class_id)
        <div class="text-center py-8 text-gray-500 text-sm">
            No students enrolled in this class, or no class selected.
        </div>
    @else
        <div class="text-center py-8 text-gray-500 text-sm">
            Select a class to start taking attendance.
        </div>
    @endif
</div>