<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * توسيع جدول users الافتراضي ليصبح مستخدم شركة:
 * إضافة الشركة، الفروع، حد الخصم، حالة الحساب... إلخ،
 * وجعل البريد فريدًا داخل الشركة بدلًا من فرادة عالمية.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('company_id')->nullable()->after('id')->constrained()->cascadeOnDelete(); // الشركة التابع لها المستخدم
            $table->string('phone', 20)->nullable()->after('email'); // جوال المستخدم
            $table->string('job_title', 50)->nullable(); // المسمى الوظيفي
            $table->boolean('all_branches')->default(false); // وصول لكل الفروع؟
            $table->decimal('max_discount_percent', 5, 2)->default(0.00); // أقصى نسبة خصم يمكنه منحها
            $table->boolean('is_active')->default(true); // حالة الحساب (تعطيله ينهي الجلسة)
            $table->timestamp('last_login_at')->nullable(); // آخر تسجيل دخول
            $table->unsignedBigInteger('default_branch_id')->nullable()->index(); // الفرع الافتراضي عند الدخول
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['email']); // إزالة الفرادة العالمية للبريد
            $table->unique(['company_id', 'email']); // البريد فريد داخل الشركة فقط
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['company_id', 'email']);
            $table->unique(['email']);
            $table->dropColumn([
                'company_id', 'phone', 'job_title', 'all_branches',
                'max_discount_percent', 'is_active', 'last_login_at', 'default_branch_id',
            ]);
        });
    }
};
