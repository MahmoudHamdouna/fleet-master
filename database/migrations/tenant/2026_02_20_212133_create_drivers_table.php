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
        Schema::create('drivers', function (Blueprint $table) {
            $table->id();
            $table->string('name');                // اسم السائق
            $table->string('phone')->unique();     // رقم الجوال
            $table->string('email')->nullable()->unique(); // أضفناه هنا
            $table->string('identity_number')->unique(); // رقم الهوية أو الإقامة
            $table->string('license_number');      // رقم رخصة القيادة
            $table->date('license_expiry');        // تاريخ انتهاء الرخصة (مهم للتنبيهات)
            $table->date('joined_at')->nullable();         // أضفناه هنا
            $table->string('nationality')->nullable(); // الجنسية
            $table->string('photo_path')->nullable();   // الصورة الشخصية
            $table->string('license_image_path')->nullable(); // صورة الرخصة

            // الحالة: نشط، في إجازة، موقوف
            $table->enum('status', ['active', 'on_leave', 'suspended'])->default('active');
            

            $table->softDeletes(); // الحذف الناعم (كما فعلنا في الشاحنات)
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('drivers');
    }
};
