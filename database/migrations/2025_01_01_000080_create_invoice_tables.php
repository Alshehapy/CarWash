<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * جداول الفواتير:
 * رأس الفاتورة، سطورها، ومدفوعاتها.
 */
return new class extends Migration
{
    public function up(): void
    {
        // رأس الفاتورة (بيع أو إشعار دائن).
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete(); // الشركة
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete(); // الفرع المُصدِر
            $table->string('number', 50)->unique(); // رقم الفاتورة (بادئة الفرع-السنة-تسلسل)
            $table->string('type', 20)->default('sale'); // sale / credit_note
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete(); // العميل
            $table->foreignId('vehicle_id')->nullable()->constrained()->nullOnDelete(); // السيارة
            $table->foreignId('shift_id')->nullable()->constrained()->nullOnDelete(); // الوردية
            $table->unsignedBigInteger('booking_id')->nullable()->index(); // الحجز المرتبط
            $table->unsignedBigInteger('parent_invoice_id')->nullable()->index(); // الفاتورة الأصلية (للإشعار الدائن)
            $table->string('status', 30)->default('paid'); // draft / unpaid / partial / paid / cancelled / refunded
            $table->decimal('subtotal', 10, 2)->default(0.00); // المجموع قبل الخصم والضريبة
            $table->string('discount_type', 10)->nullable(); // percent / fixed
            $table->decimal('discount_value', 10, 2)->default(0.00); // قيمة الخصم المدخلة
            $table->decimal('discount_amount', 10, 2)->default(0.00); // مبلغ الخصم الفعلي
            $table->decimal('vat_rate', 5, 2)->default(15.00); // نسبة الضريبة
            $table->decimal('vat_amount', 10, 2)->default(0.00); // مبلغ الضريبة
            $table->decimal('total', 10, 2)->default(0.00); // الإجمالي النهائي
            $table->decimal('paid_amount', 10, 2)->default(0.00); // المدفوع
            $table->decimal('change_amount', 10, 2)->default(0.00); // الفكة
            $table->decimal('estimated_cost', 10, 2)->default(0.00); // التكلفة التقديرية
            $table->decimal('estimated_profit', 10, 2)->default(0.00); // الربح التقديري
            $table->foreignId('cashier_id')->nullable()->constrained('users')->nullOnDelete(); // الكاشير
            $table->timestamp('issued_at')->nullable(); // وقت الإصدار
            $table->integer('printed_count')->default(0); // عدد مرات الطباعة
            $table->text('qr_payload')->nullable(); // نص رمز ZATCA (Base64 TLV)
            $table->string('cancel_reason')->nullable(); // سبب الإلغاء
            $table->timestamp('cancelled_at')->nullable(); // وقت الإلغاء
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete(); // من ألغى
            $table->text('notes')->nullable(); // ملاحظات
            $table->timestamps();

            $table->index(['company_id', 'branch_id', 'status']);
            $table->index(['company_id', 'issued_at']);
        });

        // سطور الفاتورة: خدمات، باقات، اشتراكات، منتجات.
        Schema::create('invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete(); // الفاتورة
            $table->string('kind', 30)->default('service'); // service / bundle / subscription_sale / product
            $table->foreignId('service_id')->nullable()->constrained()->nullOnDelete(); // الخدمة
            $table->foreignId('bundle_id')->nullable()->constrained('service_bundles')->nullOnDelete(); // الباقة
            $table->foreignId('plan_id')->nullable()->constrained('subscription_plans')->nullOnDelete(); // خطة الاشتراك
            $table->foreignId('item_id')->nullable()->constrained()->nullOnDelete(); // منتج التجزئة
            $table->string('name_snapshot', 150); // اسم البند وقت البيع (لحماية السجل)
            $table->decimal('quantity', 8, 2)->default(1.00); // الكمية
            $table->decimal('unit_price', 10, 2); // سعر الوحدة
            $table->decimal('subtotal', 10, 2); // إجمالي السطر
            $table->decimal('cost_snapshot', 10, 2)->default(0.00); // تكلفة البند وقت البيع
            $table->boolean('is_covered_by_subscription')->default(false); // مغطى باشتراك؟
            $table->foreignId('subscription_id')->nullable()->constrained('customer_subscriptions')->nullOnDelete(); // الاشتراك المستخدم
            $table->foreignId('assigned_employee_id')->nullable()->constrained('employees')->nullOnDelete(); // الفني المنفّذ
            $table->timestamps();
        });

        // مدفوعات الفاتورة (قد تكون مقسمة على أكثر من وسيلة).
        Schema::create('invoice_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete(); // الفاتورة
            $table->foreignId('shift_id')->nullable()->constrained()->nullOnDelete(); // الوردية
            $table->string('method', 20)->default('cash'); // cash / pos_card / wallet / bank_transfer
            $table->decimal('amount', 10, 2); // المبلغ المحصل
            $table->string('reference_number', 50)->nullable(); // رقم مرجع الشبكة
            $table->timestamp('paid_at'); // وقت الدفع
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_payments');
        Schema::dropIfExists('invoice_items');
        Schema::dropIfExists('invoices');
    }
};
