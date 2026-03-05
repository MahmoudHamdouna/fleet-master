<?php

namespace App\Services;

use App\Models\Expense;
use Illuminate\Support\Facades\DB;

class ExpenseService
{
    /**
     * معالجة وتسجيل مصروف جديد
     */
    public function createExpense(array $data)
    {
        return DB::transaction(function () use ($data) {
            // فحص نوع التصنيف لتنظيف البيانات المتقاطعة
            $category = \App\Models\ExpenseCategory::find($data['expense_category_id']);
            if ($category->type === 'office') {
                $data['vehicle_id'] = null;
                $data['driver_id'] = null;
            } elseif ($category->type === 'vehicle') {
                $data['driver_id'] = null;
            } elseif ($category->type === 'driver') {
                $data['vehicle_id'] = null;
            }
            $expense = Expense::create($data + ['user_id' => auth()->id()]);

            if ($expense->is_paid) {
                $expense->transaction()->create([
                    // بما أن جدولك يتطلب client_id، مرره إذا وجد أو اجعله nullable في الميجرايشن
                    'client_id'      => $data['client_id'] ?? null,
                    'type'           => 'debit', // المصروف دائماً مديونية (خروج مال)
                    'amount'         => $data['amount'],
                    'description'    => "مصروف: " . $expense->title,
                    'posting_date'   => $expense->expense_date,
                    'balance_after'  => 0, // هنا يفضل عمل Service يحسب الرصيد التراكمي
                ]);
            }
            return $expense;
        });
    }

    public function getExpensesWithRelations()
    {
        return Expense::with(['category', 'vehicle', 'driver'])->latest()->get();
    }

    /**
     * جلب إحصائيات سريعة للمصاريف (للـ Dashboard)
     */
    public function getQuickStats()
    {
        return [
            'total_paid'   => Expense::where('is_paid', true)->sum('amount'),
            'total_unpaid' => Expense::where('is_paid', false)->sum('amount'),
            'count'        => Expense::count(),
        ];
    }
}
