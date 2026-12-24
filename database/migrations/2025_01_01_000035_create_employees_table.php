<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * جدول الموظفين (قسم الموارد البشرية).
 * الموظف قد يرتبط بحساب دخول أو لا؛ فنيو الغسيل غالبًا بلا حساب.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete(); // الشركة
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete(); // الفرع المعيّن فيه
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // حساب الدخول المرتبط (اختياري)
            $table->string('name', 100); // اسم الموظف
            $table->string('phone', 20)->nullable(); // الجوال
            $table->string('job_title', 50)->nullable(); // المسمى (فني غسيل/تلميع/مشرف...)
            $table->string('national_id', 30)->nullable(); // رقم الهوية/الإقامة
            $table->date('iqama_expiry')->nullable(); // تاريخ انتهاء الإقامة (للتنبيهات)
            $table->date('hire_date')->nullable(); // تاريخ التعيين
            $table->string('salary_type', 20)->default('monthly'); // hourly / daily / weekly / monthly
            $table->decimal('salary_amount', 10, 2)->default(0.00); // قيمة الراتب الأساسي
            $table->boolean('is_active')->default(true); // على رأس العمل؟
            $table->timestamps();

            $table->index(['company_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};
