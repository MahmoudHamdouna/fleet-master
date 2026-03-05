<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTripRequest;
use App\Http\Requests\Tenant\TripRequest;
use App\Models\Trip;
use App\Models\Vehicle;
use App\Models\Driver;
use App\Models\Client;
use App\Services\TripService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class TripController extends Controller
{
    public $tripService;
    public function __construct(TripService $tripService)
    {
        $this->tripService = $tripService;
    }

    /**
     * تغيير حالة الرحلة إلى مكتملة وتوليد القيد المالي
     */
    public function complete($id, TripService $tripService)
    {
        $tripService->completeTrip($id);

        return back()->with('success', 'تم إكمال الرحلة بنجاح وتحرير السائق والشاحنة');
    }
    public function index(Request $request)
    {
        $isArchived = $request->view === 'archived';

        $trips = Trip::with(['vehicle:id,plate_number', 'driver:id,name', 'client:id,name'])
            ->when($isArchived, fn($q) => $q->onlyTrashed())
            ->when($request->search, function ($q, $s) {
                $q->where('trip_number', 'like', "%{$s}%")
                    ->orWhereHas('client', fn($c) => $c->where('name', 'like', "%{$s}%"))
                    ->orWhereHas('driver', fn($d) => $d->where('name', 'like', "%{$s}%"));
            })
            ->when($request->status, fn($q, $st) => $q->where('status', $st))
            ->latest()
            ->paginate(4)
            ->withQueryString();

        return Inertia::render('Tenant/Trips/Index', [
            'trips'    => $trips,
            // هاد للتصدير (كل السجلات - فقط الحقول اللي بتلزمك عشان الخفة)
            'export_data' => Trip::with(['client:id,name'])->latest()->get(), // هاد لكل الإكسل
            'clients'  => Client::select('id', 'name')->get(),
            // الشاحنات: نرسل الـ driver_id ضروري جداً لربط السائق تلقائياً
            'vehicles' => Vehicle::get(['id', 'plate_number', 'driver_id', 'is_available']),
            // السائقين: نرسل الكل عشان الفلترة في الـ Vue تلاقي السائق المرتبط بالشاحنة
            'drivers'  => Driver::select('id', 'name', 'is_available')->get(),
            'filters'  => $request->only(['search', 'status']),
            'isArchivedView' => $isArchived
        ]);
    }

    // 1. دالة التخزين (Store)
    public function store(TripRequest $request, TripService $tripService)
    {
        $trip = $tripService->createNewTrip($request->validated());
        return back()->with('success', 'تم إنشاء الرحلة بنجاح برقم: ' . $trip->trip_number);
    }

    // 2. دالة التحديث (Update)
    public function update(TripRequest $request, Trip $trip)
    {
        $trip->update($request->validated());
        return back()->with('success', 'تم تحديث بيانات الرحلة بنجاح' . now()->format('H:i:s'));
    }

    // تعديل سريع للحالة من الجدول
    public function updateStatus(Request $request, Trip $trip, TripService $tripService)
    {

        //. الحل الصح: منع التغيير إذا كانت الرحلة مكتملة مسبقاً
        if ($trip->status === 'completed') {
            return response()->json([
                'message' => 'عذراً، لا يمكن تغيير حالة رحلة مغلقة ومكتملة.'
            ], 422); // كود 422 يعني Unprocessable Content
        }

        // إذا اكتملت الرحلة، نسجل وقت الوصول الآن تلقائياً
        if ($request->sataus === 'completed') {
            $tripService->completeTrip($trip->id);
        } else {
            $trip->update(['status' => $request->status]);
        }

        return back()->with('success', 'تم تحديث حالة الرحلة');
    }

    public function destroy(Trip $trip)
    {
        $trip->delete();
        return back()->with('success', 'تم نقل الرحلة إلى الأرشيف');
    }

    public function restore($id)
    {
        $trip = Trip::withTrashed()->findOrFail($id);
        $trip->restore();
        return back()->with('success', 'تم استعادة الرحلة بنجاح');
    }
    public function forceDelete($id)
    {
        Trip::withTrashed()->findOrFail($id)->forceDelete();
        return back()->with('success', 'تم حذف الرحلة من السجلات نهائياً');
    }
}
