<?php
namespace App\Services;

use App\Models\Transaction;
use Illuminate\Support\Facades\DB;

class TransactionService
{
    public function getStatement(array $filters, bool $paginate = true)
    {
        $query = Transaction::query()->with(['transactionable', 'client']);

        // فلترة العميل أو الصندوق العام
        if (!empty($filters['client_id']) && $filters['client_id'] !== 'all') {
            $filters['client_id'] === 'general' ? $query->whereNull('client_id') : $query->where('client_id', $filters['client_id']);
        }

        $from = $filters['from_date'] ?? now()->startOfMonth()->format('Y-m-d');
        $to = $filters['to_date'] ?? now()->format('Y-m-d');

        // 1. حساب الرصيد الافتتاحي (كل ما قبل فترة البحث)
        $openingBalance = (float) (clone $query)->where('posting_date', '<', $from)
            ->selectRaw("SUM(CASE WHEN type = 'debit' THEN amount ELSE -amount END) as bal")
            ->value('bal') ?? 0;

        // 2. حساب صافي حركة الفترة (فقط ما بين التاريخين)
        $periodMovement = (float) (clone $query)->whereBetween('posting_date', [$from, $to])
            ->selectRaw("SUM(CASE WHEN type = 'debit' THEN amount ELSE -amount END) as bal")
            ->value('bal') ?? 0;

        // 3. الرصيد الختامي الإجمالي
        $finalBalance = $openingBalance + $periodMovement;

        // تجهيز الاستعلام الرئيسي للعرض
        $query->whereBetween('posting_date', [$from, $to])->orderBy('posting_date')->orderBy('id');

        if (!$paginate) {
            $items = $query->get();
            $this->applyRunningBalance($items, $openingBalance);
            return [
                'items' => $items,
                'opening_balance' => $openingBalance,
                'period_movement' => $periodMovement,
                'final_balance' => $finalBalance,
                'filters' => ['from_date' => $from, 'to_date' => $to]
            ];
        }

        $paginated = $query->paginate(20)->withQueryString();
        
        // حساب الرصيد التراكمي للصفحات (Running Balance)
        $prevInPeriod = (float) (clone $query)->limit(($paginated->currentPage() - 1) * 20)
            ->get()->sum(fn($tx) => $tx->type === 'debit' ? $tx->amount : -$tx->amount);

        $this->applyRunningBalance($paginated->getCollection(), $openingBalance + $prevInPeriod);

        return [
            'paginated' => $paginated,
            'opening_balance' => number_format($openingBalance, 2, '.', ''),
            'period_movement' => number_format($periodMovement, 2, '.', ''),
            'final_balance' => number_format($finalBalance, 2, '.', ''),
            'filters' => ['from_date' => $from, 'to_date' => $to]
        ];
    }

    private function applyRunningBalance($collection, $startBalance)
    {
        $collection->transform(function ($tx) use (&$startBalance) {
            $tx->type === 'debit' ? $startBalance += $tx->amount : $startBalance -= $tx->amount;
            $tx->running_balance = number_format($startBalance, 2, '.', '');
            return $tx;
        });
    }
}