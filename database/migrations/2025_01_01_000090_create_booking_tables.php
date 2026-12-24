<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * جداول الحجوزات:
 * مواعيد العملاء والخدمات المحجوزة في كل موعد.
 */
return new class extends Migration
{
    public function up(): void
    {
        // حجز موعد (من بوابة الحجز أو من الإدارة).
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete(); // الشركة
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete(); // الفرع
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete(); // العميل (إن وُجد)
            $table->foreignId('vehicle_id')->nullable()->constrained()->nullOnDelete(); // السيارة
            $table->string('customer_name', 100)->nullable(); // اسم العميل (لحجوزات الزوار)
            $table->string('customer_phone', 20)->nullable(); // جوال العميل
            $table->timestamp('starts_at'); // وقت بدء الموعد
            $table->timestamp('ends_at'); // وقت الانتهاء المتوقع
            $table->string('status', 20)->default('pending'); // pending / confirmed / in_progress / completed / cancelled / no_show
            $table->string('source', 20)->default('web'); // web / manager / walk_in
            $table->foreignId('invoice_id')->nullable()->constrained()->nullOnDelete(); // الفاتورة عند إتمام الخدمة
            $table->text('notes')->nullable(); // ملاحظات
            $table->timestamps();

            $table->index(['company_id', 'branch_id', 'starts_at']);
        });

        // الخدمات المحجوزة داخل الموعد.
        Schema::create('booking_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete(); // الحجز
            $table->foreignId('service_id')->constrained()->cascadeOnDelete(); // الخدمة
            $table->decimal('quantity', 8, 2)->default(1); // الكمية
            $table->decimal('price', 10, 2)->default(0.00); // السعر وقت الحجز
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_services');
        Schema::dropIfExists('bookings');
    }
};
