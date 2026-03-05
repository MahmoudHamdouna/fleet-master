<?php

namespace App\Services;

use App\Models\Vehicle;

class ReportingService
{

    public function getTruckBalance($vehicleId)
    {
        $vehicle = Vehicle::with(['trips', 'expenses'])->findOrFail($vehicleId);

        // 1. أرباح الرحلات بعد خصم مصاريف الـ JSON
        $tripsNet = $vehicle->trips->sum(function ($trip) {
            $jsonCosts = collect($trip->expenses)->sum('amount'); // فرضنا الحقل اسمه expenses في الـ JSON
            return $trip->amount - $jsonCosts;
        });

        // 2. إجمالي المصاريف العامة من الجدول الجديد
        $generalExpenses = $vehicle->expenses->sum('amount');

        return [
            'trips_profit' => $tripsNet,
            'fixed_costs' => $generalExpenses,
            'final_net' => $tripsNet - $generalExpenses
        ];
    }
}
