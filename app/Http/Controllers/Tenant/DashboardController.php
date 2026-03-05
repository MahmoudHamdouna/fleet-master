<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Driver;
use App\Models\Transaction;
use App\Models\Trip;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DashboardController extends Controller
{
 
    public function index()
{
    $now = now();
    
    return Inertia::render('Tenant/Dashboard', [
        'financials' => [
            'net_profit' => Transaction::selectRaw("SUM(CASE WHEN type='debit' THEN amount ELSE -amount END) as total")->value('total') ?? 0,
            'expenses' => Transaction::where('type', 'credit')->whereMonth('created_at', $now->month)->sum('amount') ?? 0,
            'monthly_chart' => Transaction::selectRaw("DATE_FORMAT(created_at, '%b') as month, SUM(amount) as total")
                                ->where('type', 'debit')
                                ->where('created_at', '>=', now()->subMonths(6))
                                ->groupBy('month')
                                ->get()
        ],
        'vehicle' => [
            'total' => Vehicle::count(),
            'active' => Vehicle::where('status', 'active')->count(),
        ],
        'trips' => [
            'completed' => Trip::where('status', 'completed')->count(),
            // جلب آخر 5 رحلات حقيقية مع علاقاتها
            'latest' => Trip::with(['driver', 'vehicle', 'client'])->latest()->take(5)->get(),
        ],
        'drivers' => Driver::withCount('trips')->orderBy('trips_count', 'desc')->take(5)->get(),
    ]);
}
}

