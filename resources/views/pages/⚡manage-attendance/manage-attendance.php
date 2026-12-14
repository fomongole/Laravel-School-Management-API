<?php

use App\Enums\AttendanceStatus;
use App\Enums\UserRole;
use App\Livewire\Concerns\HasFormValidationMessages;
use App\Models\AttendanceRecord;
use App\Models\User;
use App\Services\AttendanceService;
use App\Services\SchoolClassService;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts.admin')] class extends Component
{
    use HasFormValidationMessages;

    public $date;

    public $school_class_id = '';

    public $attendance = []; // Array to hold [student_id => status]

    public $students = [];

    protected function rules(): array
    {
        return [
            'date' => 'required|date',
            'school_class_id' => 'required|integer|exists:school_classes,id',
            'attendance' => 'array',
            'attendance.*' => ['required', Rule::in(AttendanceStatus::values())],
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'date' => 'attendance date',
            'school_class_id' => 'class',
            'attendance.*' => 'attendance status',
        ];
    }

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
        if (! $this->school_class_id || ! $this->date) {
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
        $this->validate();

        if (empty($this->attendance) || ! $this->school_class_id) {
            return;
        }

        try {
            $records = [];
            foreach ($this->attendance as $studentId => $status) {
                $records[] = [
                    'student_id' => $studentId,
                    'status' => $status,
                ];
            }

            // REUSING THE EXACT SAME API SERVICE
            $service->markBulk([
                'school_class_id' => $this->school_class_id,
                'date' => $this->date,
                'records' => $records,
            ], auth()->user());

            session()->flash('message', 'Attendance saved successfully.');

        } catch (Exception $e) {
            session()->flash('error', 'Error saving attendance: '.$e->getMessage());
        }
    }

    public function render(SchoolClassService $classService)
    {
        return $this->view([
            'classes' => $classService->getForUser(auth()->user()),
        ]);
    }
};
