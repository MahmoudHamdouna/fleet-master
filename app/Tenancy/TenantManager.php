<?php

namespace App\Tenancy;

use App\Models\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Schema;

class TenantManager
{
    protected $tenant;

    /**
     * Switch to a specific tenant's database
     */
    public function switchToTenant(Tenant $tenant)
    {
        $this->tenant = $tenant;

        // 1. مسح الاتصال الحالي (Purge) لضمان عدم تداخل البيانات
        DB::purge('tenant');

        // 2. تعديل إعدادات الاتصال في الـ Config بشكل لحظي (Runtime)
        Config::set('database.connections.tenant.database', $tenant->db_name);

        // 3. إعادة الاتصال بالقاعدة الجديدة
        DB::reconnect('tenant');

        // 4. السطر السحري: جعل اتصال المستأجر هو الافتراضي لهذا الـ Request
        // هذا سيجعل Auth::user() يبحث في قاعدة المستأجر تلقائياً
        DB::setDefaultConnection('tenant');

        // سطر إضافي لضمان أن الـ Schema يعرف القاعدة الحالية (اختياري لكنه آمن)
        Schema::connection('tenant')->defaultStringLength(191);

    }
}
