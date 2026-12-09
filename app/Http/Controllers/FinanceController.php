<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Finance\StoreInvoiceRequest;
use App\Http\Requests\Finance\StorePaymentRequest;
use App\Models\Invoice;
use App\Services\FinanceService;

class FinanceController extends Controller
{
    public function __construct(private FinanceService $financeService) {}

    public function generateInvoice(StoreInvoiceRequest $request)
    {
        $invoice = $this->financeService->generateInvoice($request->validated(), $request->user());

        return response()->json(['message' => 'Invoice generated', 'data' => $invoice], 201);
    }

    public function recordPayment(StorePaymentRequest $request, Invoice $invoice)
    {
        $payment = $this->financeService->recordPayment($invoice, $request->validated(), $request->user());

        return response()->json(['message' => 'Payment recorded successfully', 'data' => $payment], 201);
    }
}
