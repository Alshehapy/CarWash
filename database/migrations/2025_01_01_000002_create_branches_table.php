<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * جدول الفروع والمستودعات، وجدول ربط المستخدمين بالفروع.
 * - branch: فرع تشغيلي يبيع للعملاء.
 * - warehouse: مستودع تخزين فقط.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branches', function (Blueprint $table) {
            $table->id(); // المعرف الفريد للفرع/المستودع
            $table->foreignId('company_id')->constrained()->cascadeOnDelete(); // الشركة المالكة
            $table->string('name', 100); // اسم الفرع أو المستودع
            $table->string('code', 20); // رمز مختصر (يُستخدم في بادئة الفواتير)
            $table->string('type', 20)->default('branch'); // النوع: branch أو warehouse
            $table->string('phone', 20)->nullable(); // هاتف الفرع
            $table->text('address')->nullable(); // العنوان التفصيلي
            $table->decimal('lat', 10, 8)->nullable(); // خط العرض على الخريطة
            $table->decimal('lng', 11, 8)->nullable(); // خط الطول على الخريطة
            $table->integer('capacity')->default(4); // عدد السيارات المتزامنة (للمواعيد)
            $table->json('working_hours')->nullable(); // ساعات العمل لكل يوم
            $table->timestamp('busy_until')->nullable(); // قفل مؤقت عند الازدحام حتى وقت محدد
            $table->string('invoice_prefix', 10)->default('INV'); // بادئة أرقام فواتير هذا الفرع
            $table->boolean('is_active')->default(true); // هل الفرع نشط؟
            $table->timestamps();

            $table->unique(['company_id', 'code']); // لا يتكرر رمز الفرع داخل نفس الشركة
            $table->index(['company_id', 'type']); // تسريع تصفية الفروع/المستودعات
        });

        // ربط المستخدم بفروع محددة (عندما لا يملك صلاحية "كل الفروع").
        Schema::create('branch_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete(); // الفرع
            $table->foreignId('user_id')->constrained()->cascadeOnDelete(); // المستخدم
            $table->timestamps();

            $table->unique(['branch_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('branch_user');
        Schema::dropIfExists('branches');
    }
};
