<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Driver extends Model
{
    use SoftDeletes;

    protected $guarded = [];

    // لنتأكد أن التاريخ يتم التعامل معه ككائن Carbon
    protected $casts = [
        'license_expiry' => 'date',
        'joined_at' => 'date',
    ];

    public function trips()
{
    // افترضنا هنا أن اسم العمود في جدول الرحلات هو driver_id
    return $this->hasMany(Trip::class, 'driver_id');
}
}
