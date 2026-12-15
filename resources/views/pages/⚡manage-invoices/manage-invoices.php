<?php

use App\Enums\UserRole;
use App\Livewire\Concerns\HasFormValidationMessages;
use App\Models\Invoice;
use App\Models\User;
use App\Services\FinanceService;
use App\Services\SchoolYearService;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts.admin')] class extends Component
{
    use HasFormValidationMessages;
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
        'student_id' => 'required|integer|exists:users,id',
        'school_year_id' => 'required|integer|exists:school_years,id',
        'total_amount' => 'required|numeric|decimal:0,2|min:1|max:99999999.99',
        'due_date' => 'required|date',
    ];

    protected function validationAttributes(): array
    {
        return [
            'student_id' => 'student',
            'school_year_id' => 'academic year',
            'total_amount' => 'invoice amount',
            'due_date' => 'due date',
            'payment_amount' => 'payment amount',
            'payment_method' => 'payment method',
            'payment_reference' => 'payment reference',
        ];
    }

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
        } catch (ValidationException $e) {
            foreach ($e->errors() as $field => $messages) {
                $this->addError($field, $messages[0]);
            }
        }
    }

    /**
     * A school year belongs to the student's school, so a different student clears it.
     */
    public function updatedStudentId(): void
    {
        $this->school_year_id = '';
        $this->resetValidation('school_year_id');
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
            'payment_amount' => 'required|numeric|decimal:0,2|min:0.01|max:99999999.99',
            'payment_method' => ['required', 'string', Rule::in(['cash', 'mpesa', 'bank_transfer', 'cheque'])],
            'payment_reference' => 'nullable|string|max:255',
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

        } catch (ValidationException $e) {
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
        } catch (ValidationException $e) {
            session()->flash('error', $e->validator->errors()->first('invoice'));
        }
    }

    public function render(FinanceService $financeService, SchoolYearService $yearService)
    {
        $isSuperAdmin = auth()->user()->role === UserRole::SUPER_ADMIN;

        $studentQuery = User::where('role', UserRole::STUDENT);
        if (! $isSuperAdmin) {
            $studentQuery->where('school_id', auth()->user()->school_id);
        }

        $students = $studentQuery->orderBy('name')->get();

        // Years follow the invoiced student's school; a super-admin has no school of their
        // own, so they pick the student first.
        $schoolId = $isSuperAdmin
            ? $students->firstWhere('id', (int) $this->student_id)?->school_id
            : auth()->user()->school_id;

        return $this->view([
            'invoices' => $financeService->getForUser(auth()->user()),
            'students' => $students,
            'schoolYears' => $schoolId !== null ? $yearService->getOptions(auth()->user(), (int) $schoolId) : collect(),
        ]);
    }
};
