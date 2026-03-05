<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Vehicle extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * تحديد الاتصال الافتراضي لهذا الموديل.
     * بما أن هذا الموديل خاص بالمستأجر، نجعله يستخدم اتصال 'tenant'.
     */
    protected $connection = 'tenant';

    /**
     * الأعمدة المسموح بتعبئتها (Mass Assignment)
     */
    protected $guarded = [];

    /**
     * Casts لقيم الأعمدة
     */
    protected $casts = [
        'max_payload_weight' => 'decimal:2',
    ];

    public function driver()
    {
        return $this->belongsTo(Driver::class, 'driver_id');
    }

    /**
     * Scope لجلب الشاحنات النشطة فقط (Senior Tip)
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }
}
