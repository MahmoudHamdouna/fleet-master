<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Tenant extends Model
{
    use SoftDeletes;

    protected $connection = 'mysql';

    // الأعمدة المسموح بتعبئتها جملة واحدة
    protected $fillable = [
        'name',
        'domain',
        'db_name',
        'db_username',
        'db_password',
        'status',
        'plan_level',
        'settings'
    ];

    // لجعل التعامل مع الإعدادات أسهل كـ Array
    protected $casts = [
        'settings' => 'array',
    ];
}