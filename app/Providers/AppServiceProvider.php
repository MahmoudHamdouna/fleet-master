<?php

namespace App\Providers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // إذا كنا نطلب دومين فرعي (وليس الدومين الرئيسي)
    // $host = request()->getHost();
    
    // // تجنب التنفيذ إذا كنا في الـ Terminal أو الدومين الرئيسي
    // if ($host !== 'localhost' && $host !== '127.0.0.1') {
    //     $tenant = \App\Models\Tenant::where('domain', $host)->first();
        
    //     if ($tenant) {
    //         // حقن مباشر للإعدادات
    //         config(['database.connections.tenant.database' => $tenant->db_name]);
    //         DB::purge('tenant');
    //         DB::setDefaultConnection('tenant');
    //     }}
    //     Vite::prefetch(concurrency: 3);

    $host = request()->getHost();
    
    // أضف الدومين الرئيسي الخاص بك هنا (مثلاً smart-transport.test)
    $centralDomains = ['localhost', '127.0.0.1', 'smart-transport.test'];

    if (!in_array($host, $centralDomains)) {
        $tenant = \App\Models\Tenant::where('domain', $host)->first();
        
        if ($tenant) {
            config(['database.connections.tenant.database' => $tenant->db_name]);
            DB::purge('tenant');
            DB::setDefaultConnection('tenant');
        } else {
            // إذا كان الدومين فرعي ولكن غير مسجل في قاعدة البيانات
            abort(404, 'الشركة غير مسجلة لدينا.');
        }
    }

    Vite::prefetch(concurrency: 3);
    }
}
