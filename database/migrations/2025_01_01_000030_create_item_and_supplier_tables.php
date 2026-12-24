<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * جداول المخزون الأساسية والموردين:
 * وحدات القياس، تصنيفات الأصناف، الأصناف، والموردون.
 */
return new class extends Migration
{
    public function up(): void
    {
        // وحدات القياس (لتر، حبة، كرتون...).
        Schema::create('units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete(); // الشركة
            $table->string('name', 50); // اسم الوحدة
            $table->string('code', 20)->nullable(); // رمز مختصر (L، PCS...)
            $table->timestamps();
        });

        // تصنيفات الأصناف (مواد كيميائية، عُهد، تجزئة...).
        Schema::create('item_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete(); // الشركة
            $table->string('name', 100); // اسم التصنيف
            $table->timestamps();
        });

        // الأصناف: مواد رئيسية / عُهد بسيطة / منتجات تجزئة.
        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete(); // الشركة
            $table->string('code', 50); // كود/باركود الصنف
            $table->string('name_ar', 100); // الاسم العربي
            $table->string('name_en', 100)->nullable(); // الاسم الإنجليزي
            $table->string('item_class', 20)->default('main'); // main / simple / retail
            $table->foreignId('category_id')->nullable()->constrained('item_categories')->nullOnDelete(); // التصنيف
            $table->foreignId('unit_id')->nullable()->constrained()->nullOnDelete(); // وحدة القياس
            $table->decimal('min_stock', 10, 2)->default(0.00); // حد الطلب الأدنى (للتنبيه)
            $table->decimal('reorder_qty', 10, 2)->default(0.00); // كمية إعادة الطلب المقترحة
            $table->boolean('is_diluted')->default(false); // مادة مركزة تُخفف؟
            $table->decimal('dilution_water_parts', 5, 2)->default(0.00); // أجزاء الماء لكل جزء مركز
            $table->decimal('cost_price', 10, 2)->default(0.00); // تكلفة الوحدة الافتراضية
            $table->decimal('sale_price', 10, 2)->default(0.00); // سعر البيع (للتجزئة)
            $table->boolean('is_active')->default(true); // نشط؟
            $table->timestamps();

            $table->unique(['company_id', 'code']); // كود الصنف فريد داخل الشركة
            $table->index(['company_id', 'item_class']);
        });

        // الموردون: تُستخدم في فواتير الشراء.
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete(); // الشركة
            $table->string('name', 120); // اسم المورد
            $table->string('phone', 20)->nullable(); // الهاتف
            $table->string('email', 100)->nullable(); // البريد
            $table->string('vat_number', 20)->nullable(); // الرقم الضريبي للمورد
            $table->text('address')->nullable(); // العنوان
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('suppliers');
        Schema::dropIfExists('items');
        Schema::dropIfExists('item_categories');
        Schema::dropIfExists('units');
    }
};
