<?php


namespace App\Services;

use App\Models\Driver;
use App\Models\Trip;
use App\Models\Vehicle;
use Illuminate\Support\Facades\DB;

class TripService
{
    protected $financialService;

    public function __construct(FinancialService $financialService)
    {
        $this->financialService = $financialService;
    }

    public function createNewTrip(array $data)
    {
        return DB::transaction(function () use ($data) {
            // 1. قفل الأصول والتحقق
            $vehicle = Vehicle::lockForUpdate()->findOrFail($data['vehicle_id']);
            $driver  = Driver::lockForUpdate()->findOrFail($data['driver_id']);

            // 1. تحديد النمط المخصص للشهر الحالي (مثلاً TRP-2603-)
            $prefix = 'TRP-' . now()->format('ym') . '-';

            // 2. البحث عن آخر رحلة تم إنشاؤها تبدأ بهذا النمط
            $lastTrip = Trip::withTrashed()
                ->where('trip_number', 'like', $prefix . '%')
                ->orderByRaw('CAST(SUBSTRING(trip_number, -3) AS UNSIGNED) DESC')
                ->first();

            // 3. استخراج الرقم المتسلسل أو البدء من 1 إذا لم يوجد رحلات هذا الشهر
            $nextSequence = 1;
            if ($lastTrip) {
                // نأخذ آخر 3 خانات ونحولها لرقم ونزيد 1
                $lastNumber = (int) substr($lastTrip->trip_number, -3);
                $nextSequence = $lastNumber + 1;
            }

            // 4. توليد الرقم الجديد
            $data['trip_number'] = $prefix . str_pad($nextSequence, 3, '0', STR_PAD_LEFT);
            $data['status'] = 'pending';

            // 2. إنشاء الرحلة
            $trip = Trip::create($data);

            // 4. قفل الشاحنة والسائق
            $vehicle->update(['is_available' => false]);
            $driver->update(['is_available' => false]);

            // 5. الترحيل المالي (إيرادات الرحلة - ذمة على العميل)
            if ($data['total_revenue'] > 0) {
                $this->financialService->recordTransaction(
                    $trip,
                    $data['client_id'],
                    'debit', // مدين (العميل عليه فلوس)
                    $data['total_revenue'],
                    "إيراد الرحلة {$data['trip_number']} من {$data['origin']} إلى {$data['destination']}",
                    $data['departure_time']
                );
            }

            // 6. ترحيل المصاريف (Expenses) إذا وُجدت
            if (($data['total_expenses'] ?? 0) > 0) {
                $this->financialService->recordTransaction(
                    $trip,
                    null, // ترحيل عام أو للصندوق
                    'credit', // دائن (خرجت من الصندوق)
                    $data['total_expenses'],
                    "مصاريف تشغيل الرحلة {$data['trip_number']}",
                    $data['departure_time']
                );
            }

            return $trip;
        });
    }



    public function completeTrip($tripId)
    {
        return DB::transaction(function () use ($tripId) {
            $trip = Trip::with(['vehicle', 'driver'])->lockForUpdate()->findOrFail($tripId);

            $trip->update(['status' => 'completed', 'arrival_time' => now()]);
            $trip->vehicle->update(['is_available' => true]);
            $trip->driver->update(['is_available' => true]);

            return $trip;
        });
    }
}
