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
        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('domain')->unique();
            $table->string('db_name')->unique();

            // 1. الأمان والربط (Credentials)
            // أحياناً تحتاج مستخدم/كلمة سر مختلفة لكل قاعدة بيانات لزيادة الأمان
            $table->string('db_username')->nullable();
            $table->string('db_password')->nullable();

            // 2. الحالة التشغيلية (Status Management)
            // هل الشركة دفعت الاشتراك؟ هل الحساب موقوف؟
            $table->enum('status', ['active', 'inactive', 'suspended', 'pending'])
                ->default('pending');

            // 3. خطة الاشتراك (Subscription Plan)
            // للتحكم في الميزات المتاحة (مثلاً خطة Gold تسمح بـ 100 شاحنة، Basic بـ 10 فقط)
            $table->string('plan_level')->default('free');

            // 4. الإعدادات المخصصة (Customization)
            // لتخزين إعدادات مثل اللوجو، الألوان، أو توقيت المنطقة (Timezone) الخاص بالشركة
            $table->json('settings')->nullable();

            // 5. الأرشفة (Soft Deletes)
            // إذا أرادت شركة إلغاء الاشتراك، لا نحذف بياناتها فوراً بل نؤرشفها
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tenants');
    }
};
