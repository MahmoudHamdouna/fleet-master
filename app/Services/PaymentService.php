<?php

namespace App\Services;

use App\Models\Payment;
use Illuminate\Support\Facades\DB;

class PaymentService
{
    protected $financialService;

    public function __construct(FinancialService $financialService)
    {
        $this->financialService = $financialService;
    }

    public function receivePayment(array $data)
    {
        return DB::transaction(function () use ($data) {
            // 1. إنشاء سجل الدفع
            $payment = Payment::create([
                'client_id'       => $data['client_id'],
                'amount'          => $data['amount'],
                'method'          => $data['method'],
                'reference_number' => $data['reference_number'] ?? null,
                'payment_date'    => $data['payment_date'],
                'notes'           => $data['notes'] ?? null,
                'created_by'      => auth()->id(),
            ]);

            // 2. تسجيل قيد التحصيل (Credit)
            $this->financialService->recordTransaction(
                $payment,
                $payment->client_id,
                'credit',
                $payment->amount,
                "سند قبض رقم #{$payment->id} - طريقة الدفع: {$payment->method}",
                $payment->payment_date
            );

            return $payment;
        });
    }
}