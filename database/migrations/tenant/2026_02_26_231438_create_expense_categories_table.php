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
        Schema::create('expense_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // اسم التصنيف (سولار، صيانة، قطع غيار، رواتب...)
            // النوع: vehicle (شاحنة), driver (موظف), office (إداري)
        $table->enum('type', ['vehicle', 'driver', 'office'])->default('office');
            $table->timestamps();
            $table->softDeletes(); // نصيحة سينيور: خليها دائماً في الجداول المالية للأمان
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('expense_categories');
    }
};
