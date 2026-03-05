<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Services\TransactionService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ReportsController extends Controller
{
    protected $transactionService;
    public function __construct(TransactionService $service)
    {
        $this->transactionService = $service;
    }

    public function statement(Request $request, TransactionService $service)
    {
        // ليش true؟ عشان الـ Service يعرف إنه لازم يرجع LengthAwarePaginator
        // وده بيضمن إن الشاشة الرئيسية سريعة وما بتعمل Load لآلاف السجلات مرة واحدة.
        return Inertia::render('Tenant/Reports/Statement', [
            'transactions' => $this->transactionService->getStatement($request->all(), true),
            'clients' => Client::select('id', 'name')->get(),
            'filters' => $request->only(['client_id', 'from_date', 'to_date'])
        ]);
    }

    public function printStatement(Request $request, TransactionService $service)
    {
        // نستخدم نفس الـ Service لكن مع paginate = false
        $data = $this->transactionService->getStatement($request->all(), false);

        return Inertia::render('Tenant/Reports/PrintStatement', [
            'transactions' => $data,
            'client' => $request->client_id !== 'all' && $request->client_id !== 'general'
                ? Client::find($request->client_id)
                : null,
            'filters' => $request->all(),
            'company' => [
                'name' => 'شركة الذكي للنقل والخدمات اللوجستية',
                'phone' => '+970 599 000 000',
                'address' => 'غزة - الرمال - برج فلسطين',
                'logo' => '/assets/logo-dark.png'
            ]

        ]);
    }

    // public function exportStatementPdf(Request $request, TransactionService $service)
    // {
    //     // جلب نفس البيانات المستخدمة في الشاشة
    //     $reportData = $service->getStatement($request->all());

    //     // جلب اسم العميل إذا وجد للعنوان
    //     $client = $request->client_id ? \App\Models\Client::find($request->client_id) : null;

    //     $pdf = Pdf::loadView('pdf.statement', [
    //         'transactions' => $reportData['items'],
    //         'opening_balance' => $reportData['opening_balance'],
    //         'final_balance' => $reportData['final_balance'],
    //         'client' => $client,
    //         'filters' => $request->all()
    //     ])->setPaper('a4', 'portrait');

    //     // اسم الملف يكون ديناميكي ومحترف
    //     $filename = 'Statement-' . ($client ? $client->name : 'General') . '-' . now()->format('Y-m-d') . '.pdf';

    //     return $pdf->download($filename);
    // }

    public function customerBalances()
    {
        // جلب العملاء مع حساب الرصيد (مدين - دائن) لكل واحد في استعلام واحد
        $customers = Client::select('id', 'name', 'phone')
            ->withSum(['transactions as total_debit' => function ($query) {
                $query->where('type', 'debit');
            }], 'amount')
            ->withSum(['transactions as total_credit' => function ($query) {
                $query->where('type', 'credit');
            }], 'amount')
            ->get()
            ->map(function ($client) {
                // حساب الصافي
                $client->balance = $client->total_debit - $client->total_credit;
                return $client;
            });

        return Inertia::render('Tenant/Reports/CustomerBalances', [
            'customers' => $customers,
            'grand_total' => $customers->sum('balance') // إجمالي ديون السوق بالكامل
        ]);
    }
}
