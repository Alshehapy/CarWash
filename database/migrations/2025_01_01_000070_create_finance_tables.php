<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * الجداول المالية:
 * الورديات وحركات النقدية، تصنيفات المصروفات، المصروفات ومدفوعاتها،
 * الإيرادات المتنوعة، وأكواد الخصم الترويجية.
 */
return new class extends Migration
{
    public function up(): void
    {
        // وردية الكاشير: من فتح الدرج حتى إغلاقه ومطابقة النقدية.
        Schema::create('shifts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete(); // الشركة
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete(); // الفرع
            $table->foreignId('user_id')->constrained()->cascadeOnDelete(); // الكاشير المسؤول
            $table->timestamp('starts_at'); // وقت فتح الوردية
            $table->timestamp('ends_at')->nullable(); // وقت الإغلاق
            $table->string('status', 20)->default('open'); // open / closed
            $table->decimal('opening_cash', 10, 2)->default(0.00); // رصيد الفكة الافتتاحي
            $table->decimal('closing_cash_declared', 10, 2)->nullable(); // النقدية الفعلية المعلنة عند الإغلاق
            $table->decimal('expected_cash', 10, 2)->nullable(); // النقدية المتوقعة حسابيًا
            $table->decimal('difference', 10, 2)->nullable(); // الفارق (معلن − متوقع)
            $table->text('notes')->nullable(); // تبرير الفارق
            $table->timestamps();

            $table->index(['company_id', 'branch_id', 'status']);
        });

        // حركات النقدية داخل الوردية (مبيعات نقدية، مصروفات من الدرج، استرداد...).
        Schema::create('cash_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete(); // الشركة
            $table->foreignId('shift_id')->constrained()->cascadeOnDelete(); // الوردية
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete(); // الفرع
            $table->string('type', 30); // sale / refund / expense / deposit / withdrawal / income
            $table->decimal('amount', 10, 2); // المبلغ
            $table->string('reference_type')->nullable(); // مصدر الحركة
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('notes')->nullable(); // ملاحظات
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); // المنفّذ
            $table->timestamp('occurred_at'); // وقت الحركة
            $table->timestamps();
        });

        // تصنيفات المصروفات (إيجار، كهرباء، صيانة...).
        Schema::create('expense_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete(); // الشركة
            $table->string('name', 100); // اسم التصنيف
            $table->timestamps();
        });

        // سندات المصروفات.
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete(); // الشركة
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete(); // الفرع (أو عام)
            $table->foreignId('category_id')->nullable()->constrained('expense_categories')->nullOnDelete(); // التصنيف
            $table->date('expense_date'); // تاريخ المصروف
            $table->string('voucher_no', 50)->unique(); // رقم سند الصرف
            $table->string('reference_no', 50)->nullable(); // رقم مستند خارجي
            $table->text('description'); // البيان/السبب
            $table->decimal('amount', 10, 2); // إجمالي المصروف
            $table->decimal('paid_amount', 10, 2)->default(0.00); // المدفوع فعليًا
            $table->string('status', 20)->default('paid'); // unpaid / partial / paid
            $table->boolean('is_recurring')->default(false); // مصروف دوري؟
            $table->string('recurrence', 20)->nullable(); // days / monthly / yearly
            $table->string('attachment')->nullable(); // مرفق الإيصال
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); // المنشئ
            $table->timestamps();
        });

        // مدفوعات المصروف (قد يُدفع على دفعات).
        Schema::create('expense_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('expense_id')->constrained()->cascadeOnDelete(); // المصروف
            $table->decimal('amount', 10, 2); // المبلغ المدفوع
            $table->string('method', 20)->default('cash'); // طريقة الدفع
            $table->timestamp('paid_at'); // وقت الدفع
            $table->string('notes')->nullable(); // ملاحظات
            $table->timestamps();
        });

        // الإيرادات المتنوعة خارج مبيعات الكاشير (عقود شركات، تأجير...).
        Schema::create('incomes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete(); // الشركة
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete(); // الفرع
            $table->date('income_date'); // تاريخ الإيراد
            $table->string('voucher_no', 50)->unique(); // رقم سند القبض
            $table->string('category', 100)->nullable(); // تصنيف الإيراد
            $table->text('description'); // البيان
            $table->decimal('amount', 10, 2); // المبلغ
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); // المنشئ
            $table->timestamps();
        });

        // أكواد الخصم الترويجية.
        Schema::create('discount_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete(); // الشركة
            $table->string('code', 50); // الكود (WELCOME10...)
            $table->string('type', 10)->default('percent'); // percent / fixed
            $table->decimal('value', 10, 2); // القيمة (نسبة أو مبلغ)
            $table->decimal('min_order', 10, 2)->default(0.00); // الحد الأدنى للطلب
            $table->integer('max_uses')->nullable(); // أقصى عدد استخدام (فارغ = غير محدود)
            $table->integer('used_count')->default(0); // عدد مرات الاستخدام
            $table->date('starts_at')->nullable(); // تاريخ البدء
            $table->date('expires_at')->nullable(); // تاريخ الانتهاء
            $table->boolean('is_active')->default(true); // فعّال؟
            $table->timestamps();

            $table->unique(['company_id', 'code']); // الكود فريد داخل الشركة
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('discount_codes');
        Schema::dropIfExists('incomes');
        Schema::dropIfExists('expense_payments');
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('expense_categories');
        Schema::dropIfExists('cash_movements');
        Schema::dropIfExists('shifts');
    }
};
