<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * جدول إشعارات Laravel الداخلية (Database Notifications).
 * يُستخدم لجرس التنبيهات: مخزون منخفض، انتهاء إقامة، اشتراكات، حجوزات...
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary(); // معرف الإشعار (UUID)
            $table->string('type'); // كلاس الإشعار (SystemAlert...)
            $table->morphs('notifiable'); // صاحب الإشعار (نوع المستخدم + معرفه)
            $table->text('data'); // محتوى الإشعار (JSON: title, body, icon, url)
            $table->timestamp('read_at')->nullable(); // وقت القراءة (null = غير مقروء)
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
