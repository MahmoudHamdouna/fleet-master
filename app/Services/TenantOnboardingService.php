<?php

namespace App\Services;

use App\Models\Tenant;
use App\Tenancy\TenantManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Artisan;

class TenantOnboardingService
{
    protected $tenantManager;

    public function __construct(TenantManager $tenantManager)
    {
        $this->tenantManager = $tenantManager;
    }

    public function createTenant(array $data)
    {
        // 1. تسجيل المستأجر في القاعدة المركزية
        $tenant = Tenant::create([
            'name'     => $data['name'],
            'domain'   => $data['domain'], // مثلا: hero.lvh.me
            'db_name'  => 'tenant_' . str()->snake($data['name']),
            'status'   => 'active',
        ]);

        // 2. إنشاء قاعدة البيانات فعلياً في MySQL
        // نستخدم الاتصال المركزي لإنشاء قاعدة جديدة
        DB::statement("CREATE DATABASE IF NOT EXISTS `{$tenant->db_name}`");

        // 3. تشغيل الـ Migrations داخل القاعدة الجديدة
        $this->migrateTenant($tenant);

        // بعد تشغيل الـ Migrations
        $this->tenantManager->switchToTenant($tenant);

        \App\Models\User::create([
            'name' => $tenant->name . ' Admin',
            'email' => 'admin@' . $tenant->domain,
            'password' => bcrypt('password'), // كلمة سر افتراضية
        ]);

        return $tenant;
    }

    protected function migrateTenant(Tenant $tenant)
    {
        // تبديل الاتصال للقاعدة الجديدة
        $this->tenantManager->switchToTenant($tenant);

        // تنفيذ الهجرة
        Artisan::call('migrate', [
            '--database' => 'tenant',
            '--path'     => 'database/migrations/tenant',
            '--force'    => true,
        ]);
    }
}
