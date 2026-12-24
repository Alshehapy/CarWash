<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * جداول العملاء:
 * العملاء، سياراتهم، حركات المحفظة الرقمية، وحركات نقاط الولاء.
 */
return new class extends Migration
{
    public function up(): void
    {
        // العملاء: الجوال فريد داخل الشركة.
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete(); // الشركة
            $table->string('name', 100); // اسم العميل
            $table->string('phone', 20); // رقم الجوال (المعرف الأساسي)
            $table->string('email', 100)->nullable(); // البريد الإلكتروني
            $table->text('notes')->nullable(); // ملاحظات وتفضيلات
            $table->decimal('wallet_balance', 10, 2)->default(0.00); // رصيد المحفظة الحالي
            $table->integer('loyalty_points')->default(0); // نقاط الولاء المتاحة
            $table->string('source', 20)->default('pos'); // مصدر التسجيل: pos / booking / app
            $table->timestamps();

            $table->unique(['company_id', 'phone']); // منع تكرار العميل بنفس الجوال داخل الشركة
            $table->index(['company_id', 'name']);
        });

        // سيارات العملاء: يمكن لعميل واحد امتلاك عدة سيارات.
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete(); // الشركة
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete(); // مالك السيارة
            $table->foreignId('vehicle_class_id')->nullable()->constrained()->nullOnDelete(); // فئة السيارة (لتحديد السعر)
            $table->string('plate_number', 20); // رقم اللوحة
            $table->string('make', 50)->nullable(); // الصانع (تويوتا...)
            $table->string('model', 50)->nullable(); // الطراز
            $table->string('color', 30)->nullable(); // اللون
            $table->timestamps();

            $table->index(['company_id', 'plate_number']); // بحث سريع باللوحة
        });

        // حركات المحفظة: كل إيداع أو خصم مع الرصيد بعد الحركة.
        Schema::create('wallet_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete(); // الشركة
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete(); // العميل
            $table->string('type', 20); // credit (إيداع) أو debit (خصم)
            $table->decimal('amount', 10, 2); // مبلغ الحركة
            $table->decimal('balance_after', 10, 2); // رصيد المحفظة بعد الحركة
            $table->string('reference_type')->nullable(); // مصدر الحركة (نموذج)
            $table->unsignedBigInteger('reference_id')->nullable(); // معرف المصدر (فاتورة...)
            $table->string('notes')->nullable(); // ملاحظات
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); // المنفّذ
            $table->timestamps();
        });

        // حركات نقاط الولاء: كسب أو استبدال مع الرصيد بعد الحركة.
        Schema::create('loyalty_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete(); // الشركة
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete(); // العميل
            $table->string('type', 20); // earn (كسب) أو redeem (استبدال)
            $table->integer('points'); // عدد النقاط (موجب/سالب)
            $table->integer('balance_after'); // الرصيد بعد الحركة
            $table->string('reference_type')->nullable(); // مصدر الحركة
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loyalty_transactions');
        Schema::dropIfExists('wallet_transactions');
        Schema::dropIfExists('vehicles');
        Schema::dropIfExists('customers');
    }
};
