<?php

use Livewire\Component;
use Livewire\Attributes\Layout;
use App\Services\ReportService;
use App\Models\User;
use App\Enums\UserRole;

new #[Layout('layouts.admin')] class extends Component {

    public $selectedStudentId = '';
    public $report = null;

    public function updatedSelectedStudentId(ReportService $service)
    {
        if ($this->selectedStudentId) {
            // Scope the lookup so a crafted Livewire payload cannot load another tenant's
            // student into public state. The service re-checks authorization as well.
            $query = User::where('role', UserRole::STUDENT);
            if (auth()->user()->role !== UserRole::SUPER_ADMIN) {
                $query->where('school_id', auth()->user()->school_id);
            }
            $student = $query->findOrFail($this->selectedStudentId);
            // REUSING THE API SERVICE
            $this->report = $service->getStudentReport($student, auth()->user());
        } else {
            $this->report = null;
        }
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
