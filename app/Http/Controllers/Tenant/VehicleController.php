<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\VehicleRequest;
use App\Models\Driver;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class VehicleController extends Controller
{
    // دالة مساعدة لتجنب تكرار مسار التخزين
    private function getStoragePath(): string
    {
        $tenantDB = config('database.connections.tenant.database');
        return "tenants/{$tenantDB}/vehicles";
    }

    public function index(Request $request)
    {
        $isArchived = $request->view === 'archived';
        $vehicles = Vehicle::query()
            // تحميل السائق بطلب واحد لتجنب مشكلة N+1
            ->with('driver:id,name')
            // التبديل بين الأرشيف والنشط
            ->when($isArchived, fn($q) => $q->onlyTrashed())
            // فلاتر البحث والحالة والوقود (جمعتهم بمنطق واحد)
            ->when($request->search, fn($q, $s) => $q->where('plate_number', 'like', "%{$s}%"))
            ->when($request->status, fn($q, $st) => $q->where('status', $st))
            ->when($request->fuel_type, fn($q, $f) => $q->where('fuel_type', $f))
            ->when($request->expiry_warning, fn($q) => $q->where('license_expiry', '<=', now()->addDays(30)))
            ->latest()
            // ->get();
            ->paginate(2) // Senior Choice: دائماً استخدم Pagination
            ->withQueryString();

        // جلب الشاحنات من قاعدة بيانات المستأجر الحالي تلقائياً

        return Inertia::render('Tenant/Vehicles/Index', [
            'vehicles' => $vehicles,
            'drivers' => Driver::select('id', 'name')->get(),
            'archivedCount' => Vehicle::onlyTrashed()->count(),
            'isArchivedView' => $isArchived,
            'filters' => $request->only(['search', 'fuel_type', 'status'])
        ]);
    }

    public function store(VehicleRequest $request)
    {
        $data = $request->validated();
        if ($request->hasFile('license_image')) {
            $data['license_image_path'] = $request->file('license_image')
                ->store($this->getStoragePath(), 'public');
        }
        Vehicle::create($data);
        return back()->with('success', 'تم إضافة المركبة بنجاح');
    }

    public function update(VehicleRequest $request, Vehicle $vehicle)
    {
        $data = $request->validated();
        if ($request->hasFile('license_image')) {
            // حذف القديم
            if ($vehicle->license_image_path) {
                Storage::disk('public')->delete($vehicle->license_image_path);
            }
            $data['license_image_path'] = $request->file('license_image')
                ->store($this->getStoragePath(), 'public');
        }
        $vehicle->update($data);
        return back()->with('success', 'تم تحديث بيانات المركبة بنجاح');
    }

    public function updateStatus(Request $request, Vehicle $vehicle) {
        $request->validate(['status' => 'required|in:active,in_maintenance,retired']);
        $vehicle->update(['status' => $request->status]);
        // التعديل الجوهري: نستخدم back() بدلاً من response() لتعمل Inertia بشكل صحيح
        return back()->with('success', 'تم تحديث الحالة');
    }

    public function destroy(Vehicle $vehicle)
    {
        $vehicle->delete();
        return back()->with('success', 'تم نقل المركبة إلى الأرشيف');
    }

    public function restore($id)
    {
        Vehicle::withTrashed()->findOrFail($id)->restore();
        return back()->with('success', 'تم استعادة المركبة بنجاح.');
    }

    public function forceDelete($id)
    {
        $vehicle = Vehicle::onlyTrashed()->findOrFail($id);
        if ($vehicle->license_image_path) {
            Storage::disk('public')->delete($vehicle->license_image_path);
        }
        $vehicle->forceDelete();
        return back()->with('success', 'تم حذف المركبة نهائياً.');
    }
}
