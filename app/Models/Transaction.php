<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Transaction extends Model
{
    protected $guarded = [];

    // تأكد من تحويل المبالغ لأرقام لضمان دقة العمليات الحسابية
    protected $casts = [
        'amount' => 'double',
    'posting_date' => 'datetime:Y-m-d', // سيظهر 2026-02-22
    ];

    public function transactionable()
    {
        // هذه هي الدالة التي ستعرف هل الحركة تتبع رحلة أم دفعة
        return $this->morphTo();
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    // Scope لتسهيل جلب ميزان المراجعة
    public function scopeBalance($query) {
        return $query->selectRaw("SUM(CASE WHEN type = 'debit' THEN amount ELSE -amount END)");
    }
}
