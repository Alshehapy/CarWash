<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * جداول الرواتب والعمولات والسلف:
 * مسيرات الرواتب، السلف وأقساطها، قواعد العمولة، والعمولات المستحقة.
 */
return new class extends Migration
{
    public function up(): void
    {
        // مسير راتب شهري لكل موظف.
        Schema::create('payslips', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete(); // الشركة
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete(); // الموظف
            $table->date('period_start'); // بداية فترة الراتب
            $table->date('period_end'); // نهاية الفترة
            $table->decimal('base_amount', 10, 2)->default(0.00); // الراتب الأساسي
            $table->decimal('bonuses', 10, 2)->default(0.00); // المكافآت
            $table->decimal('commissions', 10, 2)->default(0.00); // العمولات المعتمدة
            $table->decimal('advance_deductions', 10, 2)->default(0.00); // أقساط السلف
            $table->decimal('other_deductions', 10, 2)->default(0.00); // خصومات أخرى
            $table->decimal('net_amount', 10, 2)->default(0.00); // الصافي
            $table->decimal('paid_amount', 10, 2)->default(0.00); // المدفوع
            $table->string('status', 20)->default('draft'); // draft / approved / partial / paid
            $table->text('notes')->nullable(); // ملاحظات
            $table->timestamps();

            $table->index(['company_id', 'period_start']);
        });

        // سلفة موظف مقسّمة على أقساط شهرية.
        Schema::create('advances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete(); // الشركة
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete(); // الموظف
            $table->decimal('amount', 10, 2); // إجمالي السلفة
            $table->integer('installments_count'); // عدد الأقساط
            $table->decimal('installment_amount', 10, 2); // قيمة القسط
            $table->string('first_due_month', 7); // أول شهر استقطاع YYYY-MM
            $table->decimal('remaining_amount', 10, 2); // المتبقي
            $table->string('status', 20)->default('active'); // active / completed / cancelled
            $table->text('notes')->nullable(); // ملاحظات
            $table->timestamps();
        });

        // جدول أقساط السلفة وربطها بمسير الراتب.
        Schema::create('advance_installments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('advance_id')->constrained()->cascadeOnDelete(); // السلفة
            $table->string('due_month', 7); // شهر الاستحقاق YYYY-MM
            $table->decimal('amount', 10, 2); // مبلغ القسط
            $table->string('status', 20)->default('due'); // due / deducted
            $table->foreignId('payslip_id')->nullable()->constrained()->nullOnDelete(); // المسير الذي خصمه
            $table->timestamps();
        });

        // قواعد العمولة لكل خدمة (مبلغ ثابت أو نسبة).
        Schema::create('commission_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete(); // الشركة
            $table->foreignId('service_id')->nullable()->constrained()->nullOnDelete(); // الخدمة (فارغ = عام)
            $table->string('type', 10)->default('fixed'); // fixed / percent
            $table->decimal('value', 10, 2); // قيمة العمولة
            $table->boolean('is_active')->default(true); // فعّالة؟
            $table->timestamps();
        });

        // العمولات المستحقة للفنيين عن أسطر الفواتير.
        Schema::create('commissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete(); // الشركة
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete(); // الموظف
            $table->foreignId('invoice_item_id')->nullable()->constrained()->nullOnDelete(); // سطر الفاتورة
            $table->decimal('amount', 10, 2); // مبلغ العمولة
            $table->string('status', 20)->default('pending'); // pending / approved / paid / cancelled
            $table->timestamps();

            $table->index(['company_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commissions');
        Schema::dropIfExists('commission_rules');
        Schema::dropIfExists('advance_installments');
        Schema::dropIfExists('advances');
        Schema::dropIfExists('payslips');
    }
};
