<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * جداول تشغيل المخزون:
 * الأرصدة اللحظية، حركات المخزون (Append-Only)، سندات الجرد وسطورها، وسندات الصرف.
 */
return new class extends Migration
{
    public function up(): void
    {
        // رصيد كل صنف في كل فرع/مستودع + متوسط التكلفة المرجح.
        Schema::create('stock_balances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete(); // الشركة
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete(); // الفرع/المستودع
            $table->foreignId('item_id')->constrained()->cascadeOnDelete(); // الصنف
            $table->decimal('quantity', 14, 3)->default(0.000); // الكمية الحالية
            $table->decimal('avg_cost', 12, 4)->default(0.0000); // متوسط التكلفة المرجح للوحدة
            $table->timestamps();

            $table->unique(['branch_id', 'item_id']); // سجل واحد لكل صنف في كل موقع
        });

        // سجل حركات المخزون التاريخي (لا يُعدّل/يُحذف) — Append-Only.
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete(); // الشركة
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete(); // الموقع
            $table->foreignId('item_id')->constrained()->cascadeOnDelete(); // الصنف
            $table->string('type', 30); // نوع الحركة: purchase / issue_operational / wastage / count_consumption / transfer_in / transfer_out / sale...
            $table->decimal('quantity', 14, 3); // الكمية (موجبة وارد، سالبة منصرف)
            $table->decimal('unit_cost', 12, 4)->default(0.0000); // تكلفة الوحدة وقت الحركة
            $table->decimal('total_cost', 12, 4)->default(0.0000); // إجمالي التكلفة
            $table->decimal('balance_after', 14, 3)->default(0.000); // الرصيد بعد الحركة
            $table->string('reference_type')->nullable(); // المستند المصدر (نموذج)
            $table->unsignedBigInteger('reference_id')->nullable(); // معرف المستند
            $table->text('notes')->nullable(); // ملاحظات
            $table->timestamp('occurred_at'); // وقت وقوع الحركة
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); // المنفّذ
            $table->timestamps();

            $table->index(['company_id', 'item_id']);
            $table->index(['reference_type', 'reference_id']);
        });

        // سند الجرد الدوري (رأس السند).
        Schema::create('stock_counts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete(); // الشركة
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete(); // الموقع المجرود
            $table->string('type', 20)->default('weekly'); // opening / weekly / monthly / surprise / year_end
            $table->date('count_date'); // تاريخ الجرد
            $table->string('status', 20)->default('draft'); // draft (مسودة) / posted (مرحّل)
            $table->foreignId('counted_by')->nullable()->constrained('users')->nullOnDelete(); // من عدّ
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete(); // من اعتمد
            $table->text('notes')->nullable(); // ملاحظات
            $table->timestamps();
        });

        // سطور الجرد: المتوقع مقابل المعدود والفارق وقيمته.
        Schema::create('stock_count_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_count_id')->constrained()->cascadeOnDelete(); // سند الجرد
            $table->foreignId('item_id')->constrained()->cascadeOnDelete(); // الصنف
            $table->decimal('expected_qty', 14, 3)->default(0.000); // الرصيد الدفتري المتوقع
            $table->decimal('counted_qty', 14, 3)->default(0.000); // الرصيد المعدود فعليًا
            $table->decimal('diff_qty', 14, 3)->default(0.000); // الفارق = المعدود − المتوقع
            $table->decimal('unit_cost', 12, 4)->default(0.0000); // تكلفة الوحدة
            $table->decimal('diff_value', 12, 4)->default(0.0000); // القيمة المالية للفارق
            $table->text('notes')->nullable(); // تبرير الفارق
            $table->timestamps();
        });

        // سند صرف المواد/العهد للموظفين (تشغيلي أو هالك).
        Schema::create('stock_issues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete(); // الشركة
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete(); // الفرع
            $table->foreignId('item_id')->constrained()->cascadeOnDelete(); // الصنف
            $table->decimal('quantity', 14, 3); // الكمية المنصرفة
            $table->string('issue_type', 20)->default('operational'); // operational / waste
            $table->foreignId('receiver_employee_id')->nullable()->constrained('employees')->nullOnDelete(); // المستلم
            $table->text('reason')->nullable(); // سبب الصرف (إلزامي للهالك)
            $table->decimal('returned_old_qty', 14, 3)->nullable(); // كمية العهدة القديمة المسلّمة
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete(); // الصارف
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete(); // المعتمد
            $table->timestamp('issued_at'); // وقت الصرف
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_issues');
        Schema::dropIfExists('stock_count_items');
        Schema::dropIfExists('stock_counts');
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('stock_balances');
    }
};
