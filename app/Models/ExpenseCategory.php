<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ExpenseCategory extends Model
{

protected $guarded = [];
    // علاقة مع المصاريف
    public function expenses()
    {
        return $this->hasMany(Expense::class);
    }
}
