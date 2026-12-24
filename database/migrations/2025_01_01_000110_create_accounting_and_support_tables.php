<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * جداول المحاسبة والرقابة والدعم:
 * الفترات المحاسبية ولقطاتها، سجل التدقيق، وتذاكر الدعم.
 */
return new class extends Migration
{
    public function up(): void
    {
        // الفترة المحاسبية (شهر أو سنة) وحالة قفلها.
        Schema::create('accounting_periods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete(); // الشركة
            $table->string('type', 10)->default('month'); // month / year
            $table->integer('year'); // السنة المالية
            $table->integer('month')->nullable(); // الشهر (1-12) أو فارغ للسنة
            $table->string('status', 20)->default('open'); // open / closed
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete(); // من أقفل
            $table->timestamp('closed_at')->nullable(); // وقت الإقفال
            $table->foreignId('reopened_by')->nullable()->constrained('users')->nullOnDelete(); // من أعاد الفتح
            $table->text('reopen_reason')->nullable(); // سبب إعادة الفتح
            $table->timestamps();

            $table->index(['company_id', 'year', 'month']);
        });

        // لقطة أرشيفية غير قابلة للتعديل عند إقفال الفترة.
        Schema::create('period_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('accounting_period_id')->constrained()->cascadeOnDelete(); // الفترة
            $table->json('data'); // بيانات اللقطة (إيرادات/مصروفات/فواتير...)
            $table->timestamps();
        });

        // سجل التدقيق: كل حركة حساسة.
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->nullable()->constrained()->nullOnDelete(); // الشركة
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // المستخدم
            $table->string('action', 50); // الإجراء (created/updated/deleted/posted...)
            $table->string('module', 50)->nullable(); // الوحدة (invoices/inventory...)
            $table->string('description')->nullable(); // وصف مقروء
            $table->string('model_type')->nullable(); // نوع السجل
            $table->unsignedBigInteger('model_id')->nullable(); // معرف السجل
            $table->json('old_values')->nullable(); // القيم قبل
            $table->json('new_values')->nullable(); // القيم بعد
            $table->string('ip_address', 45)->nullable(); // عنوان IP
            $table->string('user_agent')->nullable(); // المتصفح
            $table->timestamps();

            $table->index(['company_id', 'created_at']);
        });

        // تذاكر الدعم الفني.
        Schema::create('support_tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->nullable()->constrained()->nullOnDelete(); // الشركة
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // مقدّم التذكرة
            $table->string('subject'); // الموضوع
            $table->text('message'); // نص المشكلة
            $table->string('status', 20)->default('open'); // open / replied / closed
            $table->string('priority', 20)->default('normal'); // low / normal / high
            $table->text('admin_reply')->nullable(); // رد الدعم
            $table->timestamp('replied_at')->nullable(); // وقت الرد
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_tickets');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('period_snapshots');
        Schema::dropIfExists('accounting_periods');
    }
};
