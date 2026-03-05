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
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->nullable()->constrained()->onDelete('cascade');

            /** * Polymorphic Fields (Senior Level)
             * سينشئ عمودين: transactionable_id و transactionable_type
             * ليتم الربط مع (Trip) أو (Payment) تلقائياً
             */
            $table->morphs('transactionable');

            // debit = مديونية (عليه) | credit = تحصيل (له)
            $table->enum('type', ['debit', 'credit'])->index();
            $table->decimal('amount', 15, 2);

            // الرصيد التراكمي في لحظة العملية (لأغراض التدقيق السريع)
            $table->decimal('balance_after', 15, 2)->default(0);

            $table->string('description')->nullable();
            $table->date('posting_date')->index(); // تاريخ القيد المحاسبي

            $table->timestamps();

            // Indexing لسرعة البحث في التقارير المالية
            $table->index(['client_id', 'posting_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
