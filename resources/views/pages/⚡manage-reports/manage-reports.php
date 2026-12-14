<?php

use App\Enums\UserRole;
use App\Livewire\Concerns\HasFormValidationMessages;
use App\Models\User;
use App\Services\ReportService;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts.admin')] class extends Component
{
    use HasFormValidationMessages;

    public $selectedStudentId = '';

    public $report = null;

    protected function rules(): array
    {
        return [
            'selectedStudentId' => 'required|integer|exists:users,id',
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'selectedStudentId' => 'student',
        ];
    }

    public function updatedSelectedStudentId(ReportService $service)
    {
        if (! $this->selectedStudentId) {
            $this->report = null;

            return;
        }

        $this->validateOnly('selectedStudentId');

        // Scope the lookup so a crafted Livewire payload cannot load another tenant's
        // student into public state. The service re-checks authorization as well.
        $query = User::where('role', UserRole::STUDENT);
        if (auth()->user()->role !== UserRole::SUPER_ADMIN) {
            $query->where('school_id', auth()->user()->school_id);
        }
        $student = $query->findOrFail($this->selectedStudentId);
        // REUSING THE API SERVICE
        $this->report = $service->getStudentReport($student, auth()->user());
    }

    public function render()
    {
        $studentQuery = User::where('role', UserRole::STUDENT);
        if (auth()->user()->role !== UserRole::SUPER_ADMIN) {
            $studentQuery->where('school_id', auth()->user()->school_id);
        }

        return $this->view([
            'students' => $studentQuery->orderBy('name')->get(),
        ]);
    }
};
