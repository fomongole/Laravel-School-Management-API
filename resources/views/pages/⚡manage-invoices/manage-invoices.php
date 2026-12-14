<?php

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\WithPagination;
use App\Services\FinanceService;
use App\Services\SchoolYearService;
use App\Models\User;
use App\Models\Invoice;
use App\Enums\UserRole;

new #[Layout('layouts.admin')] class extends Component {
    use WithPagination;

    // Invoice Creation
    public $student_id = '';
    public $school_year_id = '';
    public $total_amount = '';
    public $due_date = '';

    // Payment Recording
    public $selectedInvoice = null;
    public $payment_amount = '';
    public $payment_method = 'cash';
    public $payment_reference = '';

    public function mount()
    {
        $this->due_date = now()->addDays(30)->format('Y-m-d');
    }

    protected $invoiceRules = [
        'student_id' => 'required|exists:users,id',
        'school_year_id' => 'required|exists:school_years,id',
        'total_amount' => 'required|numeric|min:1',
        'due_date' => 'required|date',
    ];

    public function createInvoice(FinanceService $service)
    {
        $this->validate($this->invoiceRules);

        try {
            $service->generateInvoice([
                'student_id' => $this->student_id,
                'school_year_id' => $this->school_year_id,
                'total_amount' => $this->total_amount,
                'due_date' => $this->due_date,
            ], auth()->user());

            $this->reset(['student_id', 'school_year_id', 'total_amount']);
            session()->flash('message', 'Invoice generated successfully.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            foreach ($e->errors() as $field => $messages) {
                $this->addError($field, $messages[0]);
            }
        }
    }

    public function startPayment($invoiceId)
    {
        // Scope the lookup to the tenant: public Livewire methods can be invoked from the client.
        $query = Invoice::query();
        if (auth()->user()->role !== UserRole::SUPER_ADMIN) {
            $query->where('school_id', auth()->user()->school_id);
        }
        $this->selectedInvoice = $query->findOrFail($invoiceId);
        // Auto-fill the remaining balance
        $this->payment_amount = $this->selectedInvoice->total_amount - $this->selectedInvoice->amount_paid;
    }

    public function recordPayment(FinanceService $service)
    {
        $this->validate([
            'payment_amount' => 'required|numeric|min:0.01',
            'payment_method' => 'required|string',
        ]);

        try {
            // REUSING THE API SERVICE (It prevents overpayment!)
            $service->recordPayment($this->selectedInvoice, [
                'amount' => $this->payment_amount,
                'method' => $this->payment_method,
                'reference' => $this->payment_reference,
            ], auth()->user());

            session()->flash('message', 'Payment recorded successfully.');
            $this->cancelPayment();

        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->addError('payment_amount', $e->validator->errors()->first());
        }
    }

    public function cancelPayment()
    {
        $this->selectedInvoice = null;
        $this->reset(['payment_amount', 'payment_method', 'payment_reference']);
    }

    public function cancelInvoice($invoiceId, FinanceService $service)
    {
        // The service enforces tenant access and refuses cancellation once money is recorded.
        $invoice = $service->find(Invoice::findOrFail($invoiceId), auth()->user());

        try {
            $service->cancel($invoice, auth()->user());
            session()->flash('message', 'Invoice cancelled.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            session()->flash('error', $e->validator->errors()->first('invoice'));
        }
    }

    public function render(FinanceService $financeService, SchoolYearService $yearService)
    {
        $studentQuery = User::where('role', UserRole::STUDENT);
        if (auth()->user()->role !== UserRole::SUPER_ADMIN) {
            $studentQuery->where('school_id', auth()->user()->school_id);
        }

        return $this->view([
            'invoices' => $financeService->getForUser(auth()->user()),
            'students' => $studentQuery->orderBy('name')->get(),
            'schoolYears' => $yearService->getForUser(auth()->user()),
        ]);
    }
};
