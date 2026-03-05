<?php

namespace App\Http\Middleware;

use Closure;
use App\Models\Tenant;
use App\Tenancy\TenantManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TenantIdentifier
{
    protected $tenantManager;

    public function __construct(TenantManager $tenantManager)
    {
        $this->tenantManager = $tenantManager;
    }

    public function handle(Request $request, Closure $next)
    {
        
    //     // 1. الحصول على الـ Host (مثلاً: fast.test)
    //     $host = $request->getHost();

    //     // 2. البحث عن المستأجر في القاعدة المركزية
    //     // Senior Tip: نستخدم Cache هنا لاحقاً لتحسين الأداء
    //     $tenant = Tenant::where('domain', $host)->where('status', 'active')->first();

    //     // 3. إذا لم يجد المستأجر، نوقف العملية
    //     if (!$tenant) {
    //         abort(404, 'Tenant not found or inactive.');
    //     }

    //     // تفعيل القاعدة
    // $this->tenantManager->switchToTenant($tenant);

    // // سطر الأمان الإضافي: أخبر Laravel أن يستخدم هذا الاتصال في هذا الطلب فوراً
    // DB::setDefaultConnection('tenant');
    //     return $next($request);

    // 1. تحديد الدومينات المركزية التي لا يجب أن نطبق عليها منطق الـ Tenant
    $centralDomains = ['127.0.0.1', 'localhost', 'smart-transport.test'];
    $host = $request->getHost();

    // 2. إذا كان الطلب قادماً من الدومين الرئيسي، مرره فوراً دون البحث عن مستأجر
    if (in_array($host, $centralDomains)) {
        return $next($request);
    }

    // 3. البحث عن المستأجر (منطقك القديم كما هو)
    $tenant = Tenant::where('domain', $host)->where('status', 'active')->first();

    if (!$tenant) {
        abort(404, 'Tenant not found or inactive.');
    }

    $this->tenantManager->switchToTenant($tenant);
    DB::setDefaultConnection('tenant');

    return $next($request);
    }
}