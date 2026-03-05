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
        Schema::create('trips', function (Blueprint $table) {
            $table->id();
        // الربط مع الموديلات الأخرى
        $table->foreignId('vehicle_id')->constrained()->onDelete('cascade');
        $table->foreignId('driver_id')->constrained()->onDelete('cascade');
        $table->foreignId('client_id')->nullable()->constrained()->onDelete('set null'); // إذا كان عندك جدول عملاء
        
        // تفاصيل الرحلة
        $table->string('trip_number')->unique(); // رقم مرجعي للرحلة (مثلاً: TRP-1001)
        $table->string('origin'); // نقطة الانطلاق
        $table->string('destination'); // وجهة الوصول
        $table->dateTime('departure_time'); // وقت التحرك
        $table->dateTime('arrival_time')->nullable(); // وقت الوصول المتوقع/الفعلي
        
        // البيانات المالية
        $table->decimal('total_revenue', 10, 2)->default(0); // إجمالي إيراد الرحلة
        $table->decimal('total_expenses', 10, 2)->default(0); // إجمالي المصاريف (بنزين، كرتية، إلخ)
        
        // الحالة
        $table->enum('status', ['pending', 'in_progress', 'completed', 'cancelled'])->default('pending');
        
        $table->text('notes')->nullable();
        $table->timestamps();
        $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('trips');
    }
};
