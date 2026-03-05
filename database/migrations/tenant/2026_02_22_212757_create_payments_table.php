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
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            // ربط بالعميل
            $table->foreignId('client_id')->constrained()->onDelete('cascade');

            // التفاصيل المالية
            $table->decimal('amount', 15, 2); // استخدمنا 15 خانة للمبالغ الضخمة
            $table->string('method'); // [cash, check, bank_transfer, online]

            // لبيانات الشيكات أو الحوالات
            $table->string('reference_number')->nullable()->comment('رقم الشيك أو الحوالة');
            $table->date('payment_date');

            // بيانات إضافية
            $table->text('notes')->nullable();

            // التوثيق (Senior Touch)
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->timestamps();
            $table->softDeletes(); // للأمان، لا نحذف السندات المالية نهائياً
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
