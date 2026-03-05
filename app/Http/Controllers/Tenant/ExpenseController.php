<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreExpenseRequest;
use App\Models\Driver;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Vehicle;
use App\Services\ExpenseService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ExpenseController extends Controller
{
   protected $expenseService;

    public function __construct(ExpenseService $service) {
        $this->expenseService = $service;
    }

    public function index() {
        return Inertia::render('Tenant/Expenses/Index', [
            'expenses' => $this->expenseService->getExpensesWithRelations(),
        // نرسل التصنيفات مجمعة حسب النوع لسهولة الاستخدام في Vue
        'categories' => ExpenseCategory::all()->groupBy('type'), 
        'vehicles' => Vehicle::all(['id', 'plate_number']),
        'drivers' => Driver::all(['id', 'name']),
        'stats' => $this->expenseService->getQuickStats(), // نرسل الإحصائيات للشاشة فوراً
        ]);
    }

    public function store(StoreExpenseRequest $request) {
        $this->expenseService->createExpense($request->validated());
        return back()->with('success', 'تم ترحيل السند بنجاح');
    }
}
