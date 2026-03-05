<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\DriverRequest;
use App\Models\Driver;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Storage;

class DriverController extends Controller
{
    public function index(Request $request)
    {
        $isArchived = $request->view === 'archived';
        $drivers = Driver::query()
            ->when($request->search, function ($q, $search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('identity_number', 'like', "%{$search}%");
            })
            ->when($isArchived, fn($q) => $q->onlyTrashed())
            ->latest()
            // ->get();
            ->paginate(5) // تفعيل الـ Pagination
            ->withQueryString(); // للحفاظ على الفلاتر عند التنقل بين الصفحات

        return Inertia::render('Tenant/Drivers/Index', [
            'drivers' => $drivers,
            'filters' => $request->only(['search', 'view']),
            'archivedCount' => Driver::onlyTrashed()->count(),
            'isArchivedView' => $isArchived
        ]);
    }

    public function store(DriverRequest $request)
    {
        $data = $request->validated();
        if ($request->hasFile('photo')) {
            $data['photo_path'] = $request->file('photo')->store('drivers/photos', 'public');
        }
        if ($request->hasFile('license_image')) {
            $data['license_image_path'] = $request->file('license_image')->store('drivers/licenses', 'public');
        }
        // سينيور نوت: حذف الملفات الخام من المصفوفة قبل الإرسال لـ Create لتجنب خطأ Column Not Found
        // unset($data['photo']);
        // unset($data['license_image']);
        Driver::create($data);
        return back()->with('success', 'تم إضافة السائق بنجاح');
    }

    public function update(DriverRequest $request, Driver $driver)
    {
        $data = $request->validated();
        // منطق معالجة الصور الموحد
        $data['photo_path'] = $this->handleFileUpload($request, 'photo', $driver->photo_path, 'drivers/photos');
        $data['license_image_path'] = $this->handleFileUpload($request, 'license_image', $driver->license_image_path, 'drivers/licenses');

        // unset($data['photo']);
        // unset($data['license_image']);

        $driver->update(array_filter($data)); // تحديث الحقول الممتلئة فقط
        return back()->with('success', 'تم تحديث بيانات السائق');
    }
    // دالة مساعدة (Helper) لتقليل التكرار في رفع الملفات
    private function handleFileUpload($request, $key, $oldPath, $folder)
    {
        if ($request->hasFile($key)) {
            if ($oldPath) Storage::disk('public')->delete($oldPath);
            return $request->file($key)->store($folder, 'public');
        }
        return $oldPath;
    }

    public function destroy(Driver $driver)
    {
        $driver->delete(); // Soft Delete
        return back()->with('success', 'تم نقل السائق للأرشيف');
    }

    public function restore($id)
    {
        Driver::withTrashed()->findOrFail($id)->restore();
        return back()->with('success', 'تم استعادة السائق بنجاح');
    }

    public function forceDelete($id)
    {
        $driver = Driver::withTrashed()->findOrFail($id);
        // مسح الملفات الفيزيائية
        Storage::disk('public')->delete(array_filter([$driver->photo_path, $driver->license_image_path]));
        $driver->forceDelete();
        return back()->with('success', 'تم حذف السائق وصوره نهائياً');
    }
}
