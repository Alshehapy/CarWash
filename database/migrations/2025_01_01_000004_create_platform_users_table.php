<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * مستخدمو لوحة المنصة المركزية (Super Admin / الدعم).
 * جدول منفصل تمامًا عن users لمنع أي تسريب صلاحيات بين المنصة والشركات.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_users', function (Blueprint $table) {
            $table->id(); // معرف موظف المنصة
            $table->string('name', 100); // الاسم
            $table->string('email', 100)->unique(); // بريد الدخول (فريد)
            $table->string('password'); // كلمة المرور المشفرة
            $table->boolean('is_super')->default(false); // مالك المنصة (كل الصلاحيات)
            $table->json('permissions')->nullable(); // صلاحيات موظف الدعم داخل المنصة
            $table->boolean('is_active')->default(true); // حالة الحساب
            $table->rememberToken(); // تذكرني
            $table->timestamp('last_login_at')->nullable(); // آخر دخول
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_users');
    }
};
