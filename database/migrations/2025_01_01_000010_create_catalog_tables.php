<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * جداول الكتالوج:
 * فئات السيارات، تصنيفات الخدمات، الخدمات، التسعير المختلط،
 * مصفوفة التوفر، وصفة المواد، الباقات وعناصرها.
 */
return new class extends Migration
{
    public function up(): void
    {
        // تصنيفات المركبات (سيدان، SUV، بيك آب...) وتُستخدم في التسعير والتوفر.
        Schema::create('vehicle_classes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete(); // الشركة
            $table->string('name_ar', 50); // الاسم العربي (سيدان/SUV...)
            $table->string('name_en', 50)->nullable(); // الاسم الإنجليزي
            $table->integer('sort_order')->default(0); // ترتيب الظهور في الكاشير
            $table->timestamps();
        });

        // تصنيفات الخدمات (غسيل خارجي، تلميع، حماية...).
        Schema::create('service_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete(); // الشركة
            $table->string('name_ar', 50); // الاسم العربي
            $table->string('name_en', 50)->nullable(); // الاسم الإنجليزي
            $table->integer('sort_order')->default(0); // ترتيب العرض
            $table->timestamps();
        });

        // الخدمات المعروضة للبيع.
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete(); // الشركة
            $table->foreignId('category_id')->nullable()->constrained('service_categories')->nullOnDelete(); // التصنيف
            $table->string('name_ar', 100); // اسم الخدمة بالعربية
            $table->string('name_en', 100)->nullable(); // الاسم الإنجليزي
            $table->string('type', 20)->default('service'); // service (خدمة) أو addon (إضافة)
            $table->integer('duration_minutes')->default(30); // المدة التقديرية بالدقائق (للمواعيد)
            $table->boolean('is_active')->default(true); // متاحة للبيع؟
            $table->boolean('show_online')->default(true); // تظهر في بوابة الحجز؟
            $table->timestamps();

            $table->index(['company_id', 'is_active']);
        });

        // أسعار الخدمات: تدعم سعرًا موحدًا أو سعرًا لكل فئة أو لكل فرع.
        Schema::create('service_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->constrained()->cascadeOnDelete(); // الخدمة
            $table->foreignId('vehicle_class_id')->nullable()->constrained()->nullOnDelete(); // فئة السيارة (فارغ = كل الفئات)
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete(); // فرع مخصص (فارغ = كل الفروع)
            $table->decimal('price', 10, 2); // السعر قبل الضريبة
            $table->timestamps();

            // لا يتكرر نفس المزيج (خدمة + فئة + فرع).
            $table->unique(['service_id', 'vehicle_class_id', 'branch_id'], 'service_price_unique');
        });

        // مصفوفة التوفر: هل الخدمة متاحة لفئة معينة؟ (لتdisable الخدمات غير المناسبة).
        Schema::create('service_vehicle_class_availability', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->constrained()->cascadeOnDelete(); // الخدمة
            $table->foreignId('vehicle_class_id')->constrained()->cascadeOnDelete(); // فئة السيارة
            $table->boolean('is_available')->default(true); // متاحة؟ (false = تظهر معطلة)
            $table->timestamps();

            $table->unique(['service_id', 'vehicle_class_id'], 'service_availability_unique');
        });

        // وصفة المواد: الكمية المعيارية المتوقعة من كل مادة لتنفيذ الخدمة.
        // تُستخدم لحساب التكلفة التقديرية فقط، وليس للخصم الآلي من المخزون.
        Schema::create('service_materials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->constrained()->cascadeOnDelete(); // الخدمة
            $table->foreignId('vehicle_class_id')->nullable()->constrained()->nullOnDelete(); // فئة السيارة (اختياري)
            $table->unsignedBigInteger('item_id')->index(); // صنف المادة (بدون مفتاح صلب لتجنب ترتيب الترحيل)
            $table->decimal('quantity', 12, 3); // الكمية المستهلكة التقديرية
            $table->timestamps();
        });

        // باقات الخدمات المجمعة بسعر إجمالي مخفض.
        Schema::create('service_bundles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete(); // الشركة
            $table->string('name_ar', 100); // اسم الباقة
            $table->string('name_en', 100)->nullable(); // الاسم الإنجليزي
            $table->decimal('price', 10, 2); // سعر الباقة الإجمالي
            $table->boolean('is_active')->default(true); // متاحة للبيع؟
            $table->timestamps();
        });

        // الخدمات الداخلة في كل باقة.
        Schema::create('service_bundle_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_bundle_id')->constrained()->cascadeOnDelete(); // الباقة
            $table->foreignId('service_id')->constrained()->cascadeOnDelete(); // الخدمة
            $table->decimal('quantity', 8, 2)->default(1); // كمية الخدمة داخل الباقة
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_bundle_items');
        Schema::dropIfExists('service_bundles');
        Schema::dropIfExists('service_materials');
        Schema::dropIfExists('service_vehicle_class_availability');
        Schema::dropIfExists('service_prices');
        Schema::dropIfExists('services');
        Schema::dropIfExists('service_categories');
        Schema::dropIfExists('vehicle_classes');
    }
};
