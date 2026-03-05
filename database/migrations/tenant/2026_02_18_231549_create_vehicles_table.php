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
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->string('plate_number')->unique(); // لا يمكن تكرار رقم اللوحة
            $table->string('model');                 // مثلا: Mercedes Actros
            $table->string('year');                  // سنة الصنع
            $table->string('color')->nullable();

            // خصائص تقنية (مهمة للحمولات)
            $table->decimal('max_payload_weight', 10, 2)->default(0); // أقصى وزن حمولة
            $table->enum('fuel_type', ['diesel', 'gasoline', 'electric'])->default('diesel');

            // الحالة التشغيلية
            $table->enum('status', ['active', 'in_maintenance', 'retired'])->default('active');

            // الربط مع السائق (اختياري: هل للشاحنة سائق ثابت؟)
            // $table->foreignId('current_driver_id')->nullable()->constrained('users');

            $table->softDeletes(); // Senior Tip: لا تحذف البيانات أبداً، استخدم Soft Delete
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};
