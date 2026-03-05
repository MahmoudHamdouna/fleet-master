<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Tenant;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

class TenantsMigrateCommand extends Command
{
    // الاسم الذي سنستخدمه في الـ Terminal
    protected $signature = 'tenants:migrate';

    protected $description = 'Run migrations for all tenant databases';

    public function handle()
    {
        // 1. جلب جميع المستأجرين من القاعدة المركزية
        $tenants = Tenant::all();

        foreach ($tenants as $tenant) {
            $this->info("Migrating Tenant: {$tenant->name} ({$tenant->db_name})");

            try {
                // 2. تغيير الاتصال لقاعدة بيانات المستأجر الحالي
                config(['database.connections.tenant.database' => $tenant->db_name]);
                DB::purge('tenant');

                // 3. تشغيل الـ Migration
                Artisan::call('migrate', [
                    '--database' => 'tenant',
                    '--path'     => 'database/migrations/tenant',
                    '--force'    => true,
                ]);

                $this->info(Artisan::output());
            } catch (\Exception $e) {
                $this->error("Failed to migrate {$tenant->name}: " . $e->getMessage());
            }
        }

        $this->info('All tenant migrations completed!');
    }
}