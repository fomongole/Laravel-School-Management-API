<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Controllers\Concerns\AuthorizesRoles;
use App\Http\Requests\Finance\StoreInvoiceRequest;
use App\Http\Requests\Finance\StorePaymentRequest;
use App\Http\Resources\InvoiceResource;
use App\Http\Resources\PaymentResource;
use App\Models\Invoice;
use App\Services\FinanceService;
use Illuminate\Http\Request;

class FinanceController extends Controller
{
    use AuthorizesRoles;

    public function __construct(private FinanceService $financeService) {}

    public function index(Request $request)
    {
        $this->authorizeRole(UserRole::ADMIN, UserRole::SUPER_ADMIN);

        return InvoiceResource::collection($this->financeService->getForUser($request->user()));
    }

    public function generateInvoice(StoreInvoiceRequest $request)
    {
        $invoice = $this->financeService->generateInvoice($request->validated(), $request->user());

        return response()->json([
            'message' => 'Invoice generated',
            'data' => new InvoiceResource($invoice->load('student.studentProfile')),
        ], 201);
    }

    public function show(Request $request, Invoice $invoice)
    {
        $this->authorizeRole(UserRole::ADMIN, UserRole::SUPER_ADMIN);

        return new InvoiceResource($this->financeService->find($invoice, $request->user()));
    }

    public function cancel(Request $request, Invoice $invoice)
    {
        $this->authorizeRole(UserRole::ADMIN, UserRole::SUPER_ADMIN);

        $invoice = $this->financeService->cancel($invoice, $request->user());

        return response()->json([
            'message' => 'Invoice cancelled',
            'data' => new InvoiceResource($invoice->load('student.studentProfile')),
        ]);
    }

    public function payments(Request $request, Invoice $invoice)
    {
        $this->authorizeRole(UserRole::ADMIN, UserRole::SUPER_ADMIN);

        return PaymentResource::collection($this->financeService->payments($invoice, $request->user()));
    }

    public function recordPayment(StorePaymentRequest $request, Invoice $invoice)
    {
        $payment = $this->financeService->recordPayment($invoice, $request->validated(), $request->user());

        return response()->json([
            'message' => 'Payment recorded successfully',
            'data' => new PaymentResource($payment),
        ], 201);
    }
}
