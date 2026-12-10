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
?>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
    
    <!-- LEFT COLUMN: Forms -->
    <div class="space-y-6">
        
        <!-- Create Invoice Form -->
        <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200 {{ $selectedInvoice ? 'opacity-50 pointer-events-none' : '' }}">
            <h3 class="text-lg font-medium text-gray-900 mb-4">Generate Invoice</h3>
            
            @if (session()->has('message'))
                <div class="bg-green-50 text-green-700 p-3 rounded-md mb-4 text-sm">{{ session('message') }}</div>
            @endif
            @if (session()->has('error'))
                <div class="bg-red-50 text-red-700 p-3 rounded-md mb-4 text-sm">{{ session('error') }}</div>
            @endif

            <form wire:submit="createInvoice" class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700">Student</label>
                    <select wire:model="student_id" class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                        <option value="">Select Student...</option>
                        @foreach($students as $student)
                            <option value="{{ $student->id }}">{{ $student->name }}</option>
                        @endforeach
                    </select>
                    @error('student_id') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700">Academic Year</label>
                    <select wire:model="school_year_id" class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                        <option value="">Select Year...</option>
                        @foreach($schoolYears as $year)
                            <option value="{{ $year->id }}">{{ $year->name }}</option>
                        @endforeach
                    </select>
                    @error('school_year_id') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Amount</label>
                        <input type="number" wire:model="total_amount" step="0.01" class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                        @error('total_amount') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Due Date</label>
                        <input type="date" wire:model="due_date" class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                        @error('due_date') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                    </div>
                </div>

                <button type="submit" class="w-full bg-indigo-600 text-white py-2 rounded-md text-sm font-medium hover:bg-indigo-700">
                    Generate Invoice
                </button>
            </form>
        </div>

        <!-- Record Payment Form (Only shows when an invoice is selected) -->
        @if($selectedInvoice)
            <div class="bg-white p-6 rounded-lg shadow-sm border border-indigo-300 ring-2 ring-indigo-100">
                <div class="flex justify-between items-start mb-4">
                    <div>
                        <h3 class="text-lg font-medium text-gray-900">Record Payment</h3>
                        <p class="text-sm text-gray-500">Invoice: {{ $selectedInvoice->invoice_no }}</p>
                    </div>
                    <button wire:click="cancelPayment" class="text-sm text-gray-500 hover:text-gray-800 underline">Cancel</button>
                </div>

                <div class="mb-4 bg-gray-50 p-3 rounded text-sm">
                    <div class="flex justify-between text-gray-600 mb-1">
                        <span>Total Billed:</span>
                        <span>{{ number_format($selectedInvoice->total_amount, 2) }}</span>
                    </div>
                    <div class="flex justify-between text-gray-600 mb-1">
                        <span>Already Paid:</span>
                        <span>{{ number_format($selectedInvoice->amount_paid, 2) }}</span>
                    </div>
                    <div class="flex justify-between font-bold text-gray-900 border-t pt-1 mt-1">
                        <span>Balance Due:</span>
                        <span>{{ number_format($selectedInvoice->total_amount - $selectedInvoice->amount_paid, 2) }}</span>
                    </div>
                </div>

                <form wire:submit="recordPayment" class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Payment Amount</label>
                        <input type="number" wire:model="payment_amount" step="0.01" class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                        @error('payment_amount') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Method</label>
                        <select wire:model="payment_method" class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                            <option value="cash">Cash</option>
                            <option value="mpesa">M-Pesa</option>
                            <option value="bank_transfer">Bank Transfer</option>
                            <option value="cheque">Cheque</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Reference (Optional)</label>
                        <input type="text" wire:model="payment_reference" class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                    </div>

                    <button type="submit" class="w-full bg-green-600 text-white py-2 rounded-md text-sm font-medium hover:bg-green-700">
                        Submit Payment
                    </button>
                </form>
            </div>
        @endif
    </div>

    <!-- RIGHT COLUMN: Invoice List -->
    <div class="xl:col-span-2 bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Invoice / Student</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Balance</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Action</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse ($invoices as $invoice)
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm font-medium text-gray-900">{{ $invoice->invoice_no }}</div>
                            <div class="text-sm text-gray-500">{{ $invoice->student->name }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm font-bold text-gray-900">{{ number_format($invoice->total_amount - $invoice->amount_paid, 2) }}</div>
                            <div class="text-xs text-gray-500">of {{ number_format($invoice->total_amount, 2) }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            @if($invoice->status === \App\Enums\InvoiceStatus::PAID)
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">Paid</span>
                            @elseif($invoice->status === \App\Enums\InvoiceStatus::PARTIAL)
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-yellow-100 text-yellow-800">Partial</span>
                            @elseif($invoice->status === \App\Enums\InvoiceStatus::CANCELLED)
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-gray-200 text-gray-700">Cancelled</span>
                            @else
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">Unpaid</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                            @if($invoice->status === \App\Enums\InvoiceStatus::PAID)
                                <span class="text-gray-400">Completed</span>
                            @elseif($invoice->status === \App\Enums\InvoiceStatus::CANCELLED)
                                <span class="text-gray-400">Void</span>
                            @else
                                <button wire:click="startPayment({{ $invoice->id }})" class="text-indigo-600 hover:text-indigo-900 font-bold mr-3">
                                    Record Payment
                                </button>
                                @if((float) $invoice->amount_paid === 0.0)
                                    <button wire:click="cancelInvoice({{ $invoice->id }})" wire:confirm="Cancel this invoice? This cannot be undone." class="text-red-600 hover:text-red-900">
                                        Cancel
                                    </button>
                                @endif
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-6 py-4 text-center text-sm text-gray-500">No invoices found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        <div class="px-6 py-4 border-t border-gray-200">
            {{ $invoices->links() }}
        </div>
    </div>
</div>