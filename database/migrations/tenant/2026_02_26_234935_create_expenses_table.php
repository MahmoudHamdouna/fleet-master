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
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->string('title'); // وصف المصروف

            // الروابط الأساسية
            $table->foreignId('expense_category_id')->constrained()->onDelete('restrict');
            $table->foreignId('vehicle_id')->nullable()->constrained()->onDelete('set null');
            $table->foreignId('driver_id')->nullable()->constrained()->onDelete('set null');

            $table->decimal('amount', 12, 2);
            $table->date('expense_date');

            // الحالة والتوثيق
            $table->boolean('is_paid')->default(true); // كاش أو ذمم
            $table->string('reference_no')->nullable(); // رقم فاتورة أو وصل
            $table->text('notes')->nullable();

            $table->foreignId('user_id')->constrained(); // الموظف المسؤول
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('expenses');
    }
};
