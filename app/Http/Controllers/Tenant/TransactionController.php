<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Services\TransactionService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class TransactionController extends Controller
{
    protected $transactionService;

    public function __construct(TransactionService $service)
    {
        $this->transactionService = $service;
    }

    public function statement(Request $request)
    {
        // 1. استدعاء الخدمة مع الفلاتر القادمة من الطلب
        $reportData = $this->transactionService->getStatement($request->all());

        // 2. جلب قائمة الزبائن لاستخدامها في فلتر الشاشة
        $clients = Client::select('id', 'name')->get();

        // 3. إرسال البيانات لشاشة Vue
        return Inertia::render('Tenant/Reports/Statement', [
            'transactions' => $reportData,
            'clients'      => $clients,
            'filters'      => $request->only(['client_id', 'from_date', 'to_date']),
        ]);
    }
}
