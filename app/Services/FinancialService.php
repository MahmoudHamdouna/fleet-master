<?php 

namespace App\Services;

use App\Models\Client;
use App\Models\Expense;
use App\Models\Transaction;
use App\Models\Trip;
use Illuminate\Support\Facades\DB;

class FinancialService
{
    /**
     * تسجيل حركة مالية موحدة
     */
    public function recordTransaction($model, $clientId, $type, $amount, $description, $date)
    {
        // استخدام DB Transaction لضمان دقة الحساب التراكمي في لحظات الضغط المرتفع
        return DB::transaction(function () use ($model, $clientId, $type, $amount, $description, $date) {
            
            $balanceAfter = $this->calculateBalanceAfter($clientId, $type, $amount);

            return $model->transactions()->create([
                'client_id'     => $clientId,
                'type'          => $type,
                'amount'        => $amount,
                'description'   => $description,
                'posting_date'  => $date,
                'balance_after' => $balanceAfter,
            ]);
        });
    }

    /**
     * حساب الرصيد التراكمي بناءً على آخر حركة مسجلة (Performance Optimized)
     */
    private function calculateBalanceAfter($clientId, $type, $amount)
    {
        // جلب آخر حركة مالية للعميل
        $lastTransaction = Transaction::where('client_id', $clientId)
            ->latest('id') // نعتمد على الـ ID لضمان الترتيب الفعلي للادخال
            ->first();

        // إذا كانت هذه أول حركة للعميل، الرصيد السابق هو 0
        $previousBalance = $lastTransaction ? $lastTransaction->balance_after : 0;

        // حساب الرصيد الجديد
        return $type === 'debit' 
            ? $previousBalance + $amount 
            : $previousBalance - $amount;
    }

}