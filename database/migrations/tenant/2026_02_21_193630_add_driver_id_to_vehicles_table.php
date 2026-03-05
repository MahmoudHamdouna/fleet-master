<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            // إضافة حقل driver_id وربطه بجدول الـ drivers
            // استخدمنا set null عشان لو انحذف السائق، الشاحنة تضل موجودة بس بدون سائق
            $table->foreignId('driver_id')
                ->nullable()
                ->after('id') // عشان يظهر في البداية بعد الـ ID
                ->constrained('drivers')
                ->onDelete('set null');
        });
    }

    public function down()
    {
        Schema::table('vehicles', function (Blueprint $table) {
            // حذف العلاقة والحقل في حال عملنا rollback
            $table->dropForeign(['driver_id']);
            $table->dropColumn('driver_id');
        });
    }
};
