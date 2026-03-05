<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePaymentRequest;
use App\Services\PaymentService;
use App\Models\Client;
use Inertia\Inertia;

class PaymentController extends Controller
{
    protected $paymentService;

    // حقن الخدمة في المشيد
    public function __construct(PaymentService $paymentService)
    {
        $this->paymentService = $paymentService;
    }

    /**
     * عرض قائمة المدفوعات أو صفحة إنشاء سند
     */
    public function index()
    {
        return Inertia::render('Tenant/Payments/Index', [
            'payments' => \App\Models\Payment::with('client')->latest()->paginate(10),
            'clients'  => Client::select('id', 'name')->get(), // لاختيار العميل في المودل
        ]);
    }

    /**
     * تخزين سند القبض الجديد
     */
    public function store(StorePaymentRequest $request)
    {
        // استدعاء الخدمة لتنفيذ المنطق المحاسبي المعقد
        $this->paymentService->receivePayment($request->validated());

        return back()->with('success', 'تم تسجيل سند القبض وتحديث حساب العميل بنجاح');
    }

    


}