<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * جداول الاشتراكات بالزيارات:
 * خطط الاشتراك، الخدمات المشمولة، اشتراكات العملاء، وسجل الاستهلاك.
 */
return new class extends Migration
{
    public function up(): void
    {
        // خطط الاشتراك المعروضة للبيع (مثال: 5 غسلات بـ 120 ريال لمدة 60 يومًا).
        Schema::create('subscription_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete(); // الشركة
            $table->string('name', 100); // اسم الباقة
            $table->decimal('price', 10, 2); // سعر البيع قبل الضريبة
            $table->integer('visits_count'); // عدد الزيارات الممنوحة
            $table->integer('validity_days'); // مدة الصلاحية بالأيام
            $table->boolean('is_active')->default(true); // متاحة للبيع؟
            $table->timestamps();
        });

        // الخدمات التي يغطيها كل اشتراك.
        Schema::create('subscription_plan_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_plan_id')->constrained()->cascadeOnDelete(); // الخطة
            $table->foreignId('service_id')->constrained()->cascadeOnDelete(); // الخدمة المشمولة
            $table->timestamps();
        });

        // اشتراكات العملاء المشتراة ورصيد الزيارات.
        Schema::create('customer_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete(); // الشركة
            $table->foreignId('plan_id')->constrained('subscription_plans')->cascadeOnDelete(); // الخطة
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete(); // العميل
            $table->foreignId('vehicle_id')->nullable()->constrained()->nullOnDelete(); // سيارة مخصصة (اختياري)
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete(); // فرع الشراء
            $table->unsignedBigInteger('sale_invoice_id')->nullable()->index(); // فاتورة بيع الاشتراك
            $table->integer('visits_total'); // إجمالي الزيارات المشتراة
            $table->integer('visits_used')->default(0); // الزيارات المستهلكة
            $table->date('starts_at'); // تاريخ بدء السريان
            $table->date('expires_at'); // تاريخ الانتهاء
            $table->string('status', 20)->default('active'); // active / exhausted / expired / cancelled
            $table->decimal('price_paid', 10, 2)->default(0.00); // المبلغ المدفوع فعليًا
            $table->timestamps();

            $table->index(['company_id', 'status']);
        });

        // سجل استهلاك الزيارات (أي فاتورة استخدمت الاشتراك).
        Schema::create('subscription_usages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete(); // الشركة
            $table->foreignId('customer_subscription_id')->constrained()->cascadeOnDelete(); // الاشتراك
            $table->unsignedBigInteger('invoice_id')->nullable()->index(); // الفاتورة المرتبطة
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete(); // فرع الاستخدام
            $table->timestamp('used_at'); // وقت الاستخدام
            $table->string('notes')->nullable(); // ملاحظات
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_usages');
        Schema::dropIfExists('customer_subscriptions');
        Schema::dropIfExists('subscription_plan_services');
        Schema::dropIfExists('subscription_plans');
    }
};
