<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Trip extends Model
{
    use SoftDeletes;

    protected $guarded = []; // للتبسيط في الشرح

    protected $casts = [
        'expenses' => 'array',
        
    ];

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class);
    }
    public function driver()
    {
        return $this->belongsTo(Driver::class);
    }
    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function transactions()
    {
        // الرحلة الواحدة قد ينتج عنها حركة (أو أكثر في حالات متقدمة)
        return $this->morphMany(Transaction::class, 'transactionable');
    }
}
