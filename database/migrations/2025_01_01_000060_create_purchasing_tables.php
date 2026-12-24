<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * جداول المشتريات والنقل الداخلي:
 * فواتير الشراء وسطورها، أوامر النقل بين الفروع وسطورها.
 */
return new class extends Migration
{
    public function up(): void
    {
        // فاتورة شراء من مورد (الترحيل هو ما يزيد المخزون).
        Schema::create('purchase_invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete(); // الشركة
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete(); // الموقع المستلم
            $table->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete(); // المورد
            $table->string('number', 50)->unique(); // رقم الفاتورة الداخلي
            $table->string('supplier_invoice_no', 50)->nullable(); // رقم فاتورة المورد الأصلية
            $table->date('date'); // تاريخ الفاتورة
            $table->decimal('subtotal', 12, 2)->default(0.00); // المجموع قبل الخصم والضريبة
            $table->string('discount_type', 10)->nullable(); // percent / fixed
            $table->decimal('discount_amount', 12, 2)->default(0.00); // مبلغ الخصم
            $table->decimal('vat_amount', 12, 2)->default(0.00); // ضريبة المدخلات
            $table->decimal('total', 12, 2)->default(0.00); // الإجمالي النهائي
            $table->decimal('paid_amount', 12, 2)->default(0.00); // المدفوع للمورد
            $table->string('status', 20)->default('draft'); // draft / posted / cancelled
            $table->text('notes')->nullable(); // ملاحظات
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); // المنشئ
            $table->timestamps();
        });

        // سطور فاتورة الشراء (صنف + كمية + تكلفة).
        Schema::create('purchase_invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_invoice_id')->constrained()->cascadeOnDelete(); // الفاتورة
            $table->foreignId('item_id')->constrained()->cascadeOnDelete(); // الصنف
            $table->decimal('quantity', 14, 3); // الكمية المشتراة
            $table->decimal('unit_cost', 12, 4); // تكلفة الوحدة
            $table->decimal('subtotal', 12, 2); // إجمالي السطر
            $table->timestamps();
        });

        // أمر نقل بضاعة بين موقعين (فرع/مستودع).
        Schema::create('stock_transfers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete(); // الشركة
            $table->foreignId('from_branch_id')->constrained('branches')->cascadeOnDelete(); // المرسل
            $table->foreignId('to_branch_id')->constrained('branches')->cascadeOnDelete(); // المستلم
            $table->string('transfer_number', 50)->unique(); // رقم أمر النقل
            $table->string('status', 20)->default('draft'); // draft / sent / received / cancelled
            $table->timestamp('sent_at')->nullable(); // وقت الإرسال
            $table->timestamp('received_at')->nullable(); // وقت الاستلام
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); // المنشئ
            $table->text('notes')->nullable(); // ملاحظات
            $table->timestamps();
        });

        // سطور أمر النقل.
        Schema::create('stock_transfer_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_transfer_id')->constrained()->cascadeOnDelete(); // أمر النقل
            $table->foreignId('item_id')->constrained()->cascadeOnDelete(); // الصنف
            $table->decimal('quantity', 14, 3); // الكمية المنقولة
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_transfer_items');
        Schema::dropIfExists('stock_transfers');
        Schema::dropIfExists('purchase_invoice_items');
        Schema::dropIfExists('purchase_invoices');
    }
};
