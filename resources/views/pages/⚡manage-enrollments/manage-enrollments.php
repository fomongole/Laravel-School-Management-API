<?php

use App\Enums\UserRole;
use App\Livewire\Concerns\HasFormValidationMessages;
use App\Models\Enrollment;
use App\Models\User;
use App\Services\EnrollmentService;
use App\Services\SchoolClassService;
use App\Services\SchoolYearService;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts.admin')] class extends Component
{
    use HasFormValidationMessages;
    use WithPagination;

    public $student_id = '';

    public $school_class_id = '';

    public $school_year_id = '';

    public $confirmingDeletionId = null;

    protected $rules = [
        'student_id' => 'required|integer|exists:users,id',
        'school_class_id' => 'required|integer|exists:school_classes,id',
        'school_year_id' => 'required|integer|exists:school_years,id',
    ];

    protected function validationAttributes(): array
    {
        return [
            'student_id' => 'student',
            'school_class_id' => 'class',
            'school_year_id' => 'academic year',
        ];
    }

    public function save(EnrollmentService $service)
    {
        $this->validate();

        try {
            // REUSING THE EXACT SAME API SERVICE
            $service->create([
                'student_id' => $this->student_id,
                'school_class_id' => $this->school_class_id,
                'school_year_id' => $this->school_year_id,
            ], auth()->user());

            $this->reset(['student_id', 'school_class_id', 'school_year_id']);
            session()->flash('message', 'Student enrolled successfully.');

        } catch (ValidationException $e) {
            // Catch cross-school or duplicate enrollment errors
            foreach ($e->errors() as $field => $messages) {
                $this->addError($field, $messages[0]);
            }
        }
    }

    /**
     * Year and class follow the student's school, so a different student clears both.
     */
    public function updatedStudentId(): void
    {
        $this->school_year_id = '';
        $this->school_class_id = '';
        $this->resetValidation(['school_year_id', 'school_class_id']);
    }

    public function setStatus($id, string $status, EnrollmentService $service)
    {
        // The service enforces tenant access, so public Livewire calls stay scoped.
        $enrollment = $service->find(Enrollment::findOrFail($id), auth()->user());
        $service->update($enrollment, ['status' => $status], auth()->user());
        session()->flash('message', 'Enrollment marked as '.$status.'.');
    }

    public function confirmDelete($id)
    {
        $this->confirmingDeletionId = $id;
    }

    public function cancelDelete()
    {
        $this->confirmingDeletionId = null;
    }

    public function delete(EnrollmentService $service)
    {
        $enrollment = $service->find(Enrollment::findOrFail($this->confirmingDeletionId), auth()->user());
        $service->delete($enrollment, auth()->user());
        $this->confirmingDeletionId = null;
        session()->flash('message', 'Enrollment removed.');
    }

    public function render(
        EnrollmentService $enrollmentService,
        SchoolClassService $classService,
        SchoolYearService $yearService
    ) {
        $isSuperAdmin = auth()->user()->role === UserRole::SUPER_ADMIN;

        // Fetch only students for the admin's school (a super-admin sees them all).
        $studentQuery = User::where('role', UserRole::STUDENT);
        if (! $isSuperAdmin) {
            $studentQuery->where('school_id', auth()->user()->school_id);
        }

        $students = $studentQuery->orderBy('name')->get();

        // Years and classes belong to the school of the student being enrolled. A
        // super-admin has no school of their own, so they pick the student first.
        $schoolId = $isSuperAdmin
            ? $students->firstWhere('id', (int) $this->student_id)?->school_id
            : auth()->user()->school_id;

        return $this->view([
            'enrollments' => $enrollmentService->getForUser(auth()->user()),
            'students' => $students,
            'classes' => $schoolId !== null ? $classService->getOptions(auth()->user(), (int) $schoolId) : collect(),
            'schoolYears' => $schoolId !== null ? $yearService->getOptions(auth()->user(), (int) $schoolId) : collect(),
        ]);
    }
};
