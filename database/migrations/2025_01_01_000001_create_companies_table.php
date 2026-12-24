<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * جدول الشركات (المستأجر الأساسي / Tenant).
 * كل بيانات النظام تعود إلى شركة واحدة عبر company_id.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $table) {
            $table->id(); // المعرف الفريد للشركة
            $table->string('name_ar', 150); // اسم الشركة بالعربية (يظهر في الفاتورة)
            $table->string('name_en', 150)->nullable(); // الاسم بالإنجليزية (اختياري)
            $table->string('slug', 100)->unique(); // معرف الشركة في الروابط مثل /lamaa
            $table->string('logo')->nullable(); // مسار ملف شعار الشركة
            $table->string('vat_number', 20)->nullable(); // الرقم الضريبي (15 رقمًا) لهيئة الزكاة
            $table->string('cr_number', 20)->nullable(); // رقم السجل التجاري
            $table->string('building_number', 10)->nullable(); // رقم المبنى في العنوان الوطني
            $table->string('street_name', 100)->nullable(); // اسم الشارع
            $table->string('district', 100)->nullable(); // الحي
            $table->string('city', 50)->nullable(); // المدينة
            $table->string('postal_code', 10)->nullable(); // الرمز البريدي
            $table->string('additional_number', 10)->nullable(); // الرقم الإضافي في العنوان الوطني
            $table->string('phone', 20)->nullable(); // هاتف المنشأة
            $table->string('email', 100)->nullable(); // البريد الرسمي للشركة
            $table->string('currency', 5)->default('SAR'); // العملة المعتمدة
            $table->decimal('vat_rate', 5, 2)->default(15.00); // نسبة ضريبة القيمة المضافة الافتراضية
            $table->decimal('global_discount_percent', 5, 2)->default(0.00); // خصم عام على مستوى الشركة
            $table->boolean('allow_negative_stock')->default(false); // السماح/منع الرصيد السالب للمخزون
            $table->string('status', 20)->default('trial'); // حالة الاشتراك: active / suspended / trial
            $table->timestamp('trial_ends_at')->nullable(); // تاريخ انتهاء الفترة التجريبية
            $table->json('settings')->nullable(); // إعدادات إضافية مرنة للشركة
            $table->timestamps(); // created_at / updated_at

            $table->index('status'); // تسريع البحث حسب حالة الشركة
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('companies');
    }
};
