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

            <form wire:submit="createInvoice" novalidate class="space-y-4">
                <div>
                    <label for="invoice-student" class="block text-sm font-medium text-gray-700 soma-required">Student</label>
                    <livewire:searchable-select
                        wire:model.live="student_id"
                        :options="$students"
                        :required="true"
                        option-description="studentProfile.admission_no"
                        input-id="invoice-student"
                        placeholder="Search students..."
                        :invalid="$errors->has('student_id')"
                        :live="true"
                        :key="'invoice-student-select-'.$errors->has('student_id')"
                    />
                    <x-field-error field="student_id" id="invoice-student-error" />
                </div>

                <div>
                    <label for="invoice-school-year" class="block text-sm font-medium text-gray-700 soma-required">Academic Year</label>
                    <livewire:searchable-select
                        wire:model="school_year_id"
                        :options="$schoolYears"
                        :required="true"
                        input-id="invoice-school-year"
                        placeholder="{{ $schoolYears->isEmpty() ? 'Select a student first' : 'Search academic years...' }}"
                        :invalid="$errors->has('school_year_id')"
                        :key="'invoice-school-year-select-'.$student_id.'-'.$errors->has('school_year_id')"
                    />
                    <x-field-error field="school_year_id" id="invoice-school-year-error" />
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label for="invoice-total-amount" class="block text-sm font-medium text-gray-700 soma-required">Amount</label>
                        <input id="invoice-total-amount" type="number" wire:model="total_amount" aria-required="true" step="0.01" @if ($errors->has('total_amount')) aria-invalid="true" aria-describedby="invoice-total-amount-error" @endif class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                        <x-field-error field="total_amount" id="invoice-total-amount-error" />
                    </div>
                    <div>
                        <label for="invoice-due-date" class="block text-sm font-medium text-gray-700 soma-required">Due Date</label>
                        <input id="invoice-due-date" type="date" wire:model="due_date" aria-required="true" @if ($errors->has('due_date')) aria-invalid="true" aria-describedby="invoice-due-date-error" @endif class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                        <x-field-error field="due_date" id="invoice-due-date-error" />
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

                <form wire:submit="recordPayment" novalidate class="space-y-4">
                    <div>
                        <label for="payment-amount" class="block text-sm font-medium text-gray-700 soma-required">Payment Amount</label>
                        <input id="payment-amount" type="number" wire:model="payment_amount" aria-required="true" step="0.01" @if ($errors->has('payment_amount')) aria-invalid="true" aria-describedby="payment-amount-error" @endif class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                        <x-field-error field="payment_amount" id="payment-amount-error" />
                    </div>
                    <div>
                        <label for="payment-method" class="block text-sm font-medium text-gray-700 soma-required">Method</label>
                        <select id="payment-method" wire:model="payment_method" aria-required="true" @if ($errors->has('payment_method')) aria-invalid="true" aria-describedby="payment-method-error" @endif class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                            <option value="cash">Cash</option>
                            <option value="mpesa">M-Pesa</option>
                            <option value="bank_transfer">Bank Transfer</option>
                            <option value="cheque">Cheque</option>
                        </select>
                        <x-field-error field="payment_method" id="payment-method-error" />
                    </div>
                    <div>
                        <label for="payment-reference" class="block text-sm font-medium text-gray-700">Reference (Optional)</label>
                        <input id="payment-reference" type="text" wire:model="payment_reference" @if ($errors->has('payment_reference')) aria-invalid="true" aria-describedby="payment-reference-error" @endif class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                        <x-field-error field="payment_reference" id="payment-reference-error" />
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