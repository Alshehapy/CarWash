<?php

namespace App\Services\Audit;

use App\Models\AuditLog;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Model;

/**
 * كاتب سجل التدقيق (Audit Trail).
 *
 * كل عملية حساسة (إنشاء/تعديل/حذف/اعتماد/إلغاء) تُسجّل هنا:
 * - الشركة والمستخدم المنفّذ.
 * - نوع الإجراء والوحدة (invoices, inventory...).
 * - وصف مقروء.
 * - الموديل المتأثر ومعرّفه.
 * - القيم القديمة والجديدة (اختياري).
 * - عنوان IP والمتصفح.
 *
 * يُستدعى عبر: app(AuditLogger::class)->log('created', 'invoices', 'وصف', $model);
 */
class AuditLogger
{
    /**
     * @param  string  $action  الإجراء (created, updated, deleted, posted...)
     * @param  string|null  $module  الوحدة (invoices, inventory, users...)
     * @param  string|null  $description  وصف عربي للحركة
     * @param  Model|null  $model  السجل المتأثر
     * @param  array  $old  القيم قبل التغيير
     * @param  array  $new  القيم بعد التغيير
     */
    public function log(
        string $action,
        ?string $module = null,
        ?string $description = null,
        ?Model $model = null,
        array $old = [],
        array $new = [],
    ): void {
        AuditLog::create([
            'company_id' => app(TenantContext::class)->id(),
            'user_id' => auth()->id(),
            'action' => $action,
            'module' => $module,
            'description' => $description,
            'model_type' => $model ? $model::class : null,
            'model_id' => $model?->getKey(),
            'old_values' => $old ?: null,
            'new_values' => $new ?: null,
            'ip_address' => request()->ip(),
            'user_agent' => (string) request()->userAgent(),
        ]);
    }
}
