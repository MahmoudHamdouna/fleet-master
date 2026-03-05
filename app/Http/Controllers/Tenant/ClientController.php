<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\ClientRequest;
use App\Models\Client;
use App\Models\Transaction;
use ArPHP\I18N\Arabic;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class ClientController extends Controller
{
    /**
     * عرض قائمة العملاء مع الفلترة والإحصائيات السريعة
     */
    public function index(Request $request)
    {
        // 1. استخدام Pipeline أو Query Builder منظم
        $query = Client::query();

        // التعامل مع الأرشفة
        if ($request->status === 'archived') {
            $query->onlyTrashed();
        }

        // البحث الذكي (تم إضافة الرقم الضريبي للبحث)
        $query->when($request->search, function ($q, $search) {
            $q->where(function ($sub) use ($search) {
                $sub->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('tax_number', 'like', "%{$search}%");
            });
        });

        // 2. جلب البيانات المالية والنشاط (Eager Loading & Aggregates)
        $clients = $query->withCount(['trips' => fn($q) => $q->where('status', 'completed')])
            // سينيور تريك: جلب المجاميع المالية لكل صف بكفاءة عالية
            ->withSum(['transactions as total_debit' => fn($q) => $q->where('type', 'debit')], 'amount')
            ->withSum(['transactions as total_credit' => fn($q) => $q->where('type', 'credit')], 'amount')
            // ->latest()
            ->paginate(3) // زدنا العدد ليكون واقعي في الشاشة
            ->withQueryString();

        // 3. الإحصائيات العامة للـ Header
        $stats = [
            'active_count'      => Client::count(),
            'archived_count'    => Client::onlyTrashed()->count(),
            'total_receivables' => (float) DB::table('transactions')
                ->selectRaw('SUM(CASE WHEN type = "debit" THEN amount ELSE -amount END) as balance')
                ->value('balance') ?? 0
        ];

        return Inertia::render('Tenant/Clients/Index', [
            'clients' => $clients,
            'filters' => $request->only(['search', 'status']),
            'stats'   => $stats
        ]);
    }
    /**
     * تخزين عميل جديد - معالجة Transaction لضمان سلامة البيانات
     */
    public function store(ClientRequest $request)
    {
        try {
            DB::beginTransaction();

            $client = Client::create($request->validated());

            Log::channel('tenant_activity')->info("Client Created: ID {$client->id} by User " . auth()->id());

            DB::commit();
            return redirect()->back()->with('success', 'تم إضافة العميل بنجاح ✨');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Client Store Error: " . $e->getMessage());
            return redirect()->back()->with('error', 'حدث خطأ غير متوقع أثناء الحفظ.');
        }
    }

    /**
     * تحديث بيانات العميل باستخدام نفس الـ Request الموحد
     */
    public function update(ClientRequest $request, Client $client)
    {
        $client->update($request->validated());
        return redirect()->back()->with('success', 'تم تحديث بيانات العميل بنجاح ✅');
    }

    /**
     * عرض الملف الشخصي المالي للعميل (Profile)
     */
    public function show(Client $client, Request $request)
    {
        $fromDate = $request->query('from_date');
        $toDate = $request->query('to_date');
        $filter = $request->query('filter', 'all');    // الخطوة الاحترافية: نحسب الرصيد التراكمي لكل شيء أولاً في Subquery

        $subQuery = DB::table('transactions')
            ->where('client_id', $client->id)
            ->select('*')
            ->selectRaw("SUM(CASE WHEN type = 'debit' THEN amount ELSE -amount END) 
                     OVER (ORDER BY posting_date ASC, id ASC) as running_balance");

        // الخطوة الثانية: نفلتر النتائج المعروضة فقط بناءً على طلب المستخدم
        $query = Transaction::fromSub($subQuery, 't_with_balance');

        // 2. تطبيق فلتر التاريخ (على النتائج المعروضة فقط)
        if ($fromDate) {
            $query->where('posting_date', '>=', $fromDate);
        }
        if ($toDate) {
            $query->where('posting_date', '<=', $toDate);
        }

        // 3. تطبيق فلتر النوع
        if ($filter === 'trips') {
            $query->where('transactionable_type', 'like', '%Trip%');
        } elseif ($filter === 'payments') {
            $query->where('transactionable_type', 'like', '%Payment%');
        }

        $transactions = $query->orderBy('posting_date', 'desc')
            ->orderBy('created_at', 'desc')
            ->paginate(4)
            ->withQueryString(); // لضمان بقاء الفلتر عند التنقل بين الصفحات


        // $transactions->setCollection(
        //     \App\Models\Transaction::hydrate($transactions->items())
        // );

        return Inertia::render('Tenant/Clients/Show', [
            'client' => $client,
            'transactions' => $transactions,
            'filters' => [
                'from_date' => $fromDate,
                'to_date' => $toDate,
                'type' => $filter
            ],
            'financial_summary' => [
                'total_debit'  => (float) $client->transactions()->where('type', 'debit')->sum('amount'),
                'total_credit' => (float) $client->transactions()->where('type', 'credit')->sum('amount'),
                'current_balance' => (float) $client->balance,
            ]
        ]);
    }

    /**
     * الأرشفة (Soft Delete) - مع التحقق من المديونية
     */
    public function destroy(Client $client)
    {
        if ($client->balance > 0) {
            return redirect()->back()->with('error', 'لا يمكن أرشفة عميل لديه رصيد مستحق القيمة.');
        }

        $client->delete();
        return redirect()->back()->with('success', 'تم نقل العميل إلى الأرشيف 📦');
    }

    /**
     * استعادة العميل من الأرشيف
     */
    public function restore($id)
    {
        $client = Client::withTrashed()->findOrFail($id);
        $client->restore();
        return redirect()->back()->with('success', 'تم استعادة العميل إلى القائمة النشطة بنجاح');
    }

    /**
     * الحذف النهائي من قاعدة البيانات (Force Delete)
     */
    public function forceDelete($id)
    {
        $client = Client::withTrashed()->findOrFail($id);

        // حماية أمنية: منع حذف سجلات لها حركات مالية لضمان سلامة المحاسبة
        if ($client->transactions()->exists()) {
            return back()->with('error', 'يمنع الحذف النهائي لعملاء لديهم حركات مالية مسجلة؛ يكتفى بالأرشفة فقط.');
        }

        $client->forceDelete();
        return back()->with('success', 'تم حذف بيانات العميل نهائياً 🗑️');
    }

    public function printStatement(Client $client, Request $request)
    {
        // 1. نفس الاستعلام والفلترة اللي عملتها
        $query = $client->transactions()->with('transactionable');

        if ($request->from_date) $query->whereDate('posting_date', '>=', $request->from_date);
        if ($request->to_date) $query->whereDate('posting_date', '<=', $request->to_date);
        if ($request->filter && $request->filter !== 'all') {
            $type = $request->filter === 'trips' ? '%Trip%' : '%Payment%';
            $query->where('transactionable_type', 'like', $type);
        }

        $transactions = $query->orderBy('posting_date', 'asc')->get();

        $balance = 0;

        $transactions->transform(function ($tr) use (&$balance) {
            $tr->type === 'debit' ? $balance += $tr->amount : $balance -= $tr->amount;
            $tr->running_balance = $balance;
            return $tr;
        });
        return inertia('Tenant/Clients/PrintStatement', [
            'client' => $client,
            'transactions' => $transactions->map(function ($tr) {
                return [
                    'date' => \Carbon\Carbon::parse($tr->posting_date)->format('Y-m-d'),
                    'description' => $tr->description,
                    'debit' => $tr->type === 'debit' ? $tr->amount : 0,
                    'credit' => $tr->type === 'credit' ? $tr->amount : 0,
                    'balance' => $tr->running_balance,
                ];
            }),
            'summary' => [
                'total_debit' => $transactions->where('type', 'debit')->sum('amount'),
                'total_credit' => $transactions->where('type', 'credit')->sum('amount'),
                'final_balance' => $balance,
            ],
            'dates' => [
                'from' => $request->from_date, // لاحظ هنا استخدمنا from_date القادمة من الطلب
                'to' => $request->to_date
            ]
        ]);
    }

    /**
     * كشف حساب مالي تفصيلي للطباعة أو العرض
     */
    public function statement(Client $client, Request $request)
    {
        $request->validate([
            'from' => 'nullable|date',
            'to' => 'nullable|date|after_or_equal:from',
        ]);

        $fromDate = $request->from ?? now()->startOfMonth()->toDateString();
        $toDate = $request->to ?? now()->toDateString();

        // حساب الرصيد الافتتاحي باستخدام Raw Query للأداء العالي
        $openingBalance = DB::table('transactions')
            ->where('client_id', $client->id)
            ->where('posting_date', '<', $fromDate)
            ->selectRaw('SUM(CASE WHEN type = "debit" THEN amount ELSE -amount END) as balance')
            ->value('balance') ?? 0;

        $transactions = $client->transactions()
            ->whereBetween('posting_date', [$fromDate, $toDate])
            ->latest()
            ->get();

        // حساب الرصيد التراكمي (Running Balance) برمجياً
        $runningBalance = $openingBalance;
        $transactions->map(function ($t) use (&$runningBalance) {
            $t->type === 'debit' ? $runningBalance += $t->amount : $runningBalance -= $t->amount;
            $t->running_balance = $runningBalance;
            return $t;
        });

        return Inertia::render('Tenant/Clients/Statement', [
            'client' => $client,
            'report' => [
                'transactions'    => $transactions,
                'opening_balance' => (float) $openingBalance,
                'closing_balance' => (float) $runningBalance,
                'period'          => ['from' => $fromDate, 'to' => $toDate]
            ],
            'is_print' => $request->has('print')
        ]);
    }
}
