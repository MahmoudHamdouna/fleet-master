<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Services\TenantOnboardingService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class TenantRegistrationController extends Controller
{
    public function showRegisterForm()
{
    return inertia('Central/Register'); // سيقوم بالبحث عن ملف Register.vue
}
    public function register(Request $request, TenantOnboardingService $service)
    {
        $data = $request->validate([
            'name'   => 'required|string|max:255',
            'domain' => 'required|string|unique:tenants,domain',
        ]);

        // 1. إنشاء المستأجر وقاعدة البيانات والـ Migrations
        $tenant = $service->createTenant($data);

        // 2. التحويل للدومين الجديد (مثلاً: http://fast.lvh.me:8000/dashboard)
        // ملاحظة: استخدمنا Inertia::location لأننا نغير الـ Domain بالكامل
        $protocol = $request->secure() ? 'https://' : 'http://';
        $newUrl = $protocol . $tenant->domain . ':8000/dashboard';

        return Inertia::location($newUrl);
    }
}