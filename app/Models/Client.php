<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Client extends Model
{
    use SoftDeletes;

    protected $guarded = [];
    
    // العميل له رحلات كثيرة
    public function trips() {
        return $this->hasMany(Trip::class);
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }

    /**
     * حساب الرصيد الحالي (Accessor)
     * هذا ما سيسمح لك باستخدام $client->balance في أي مكان
     */
    public function getBalanceAttribute()
    {
        $debit = $this->transactions()->where('type', 'debit')->sum('amount');
        $credit = $this->transactions()->where('type', 'credit')->sum('amount');
        
        return $debit - $credit;
    }
}
