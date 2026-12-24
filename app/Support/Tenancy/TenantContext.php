<?php

namespace App\Support\Tenancy;

/**
 * سياق الشركة الحالية (Tenant Context).
 *
 * فكرة العمل:
 * - النظام يدعم عدة شركات داخل نفس قاعدة البيانات (Multi-Tenant).
 * - هذا الكلاس يحمل "معرّف الشركة النشطة" خلال الطلب الحالي فقط.
 * - النماذج التي تستخدم trait (BelongsToCompany) تقرأ هذا المعرّف
 *   لتضيف شرط company_id = ? على كل استعلام، فلا تختلط بيانات الشركات.
 *
 * ملاحظة: يُسجّل كـ Singleton في TenantServiceProvider ليبقى نفس الكائن
 * طوال عمر الطلب.
 */
class TenantContext
{
    /** معرّف الشركة الحالية، أو null إذا لم نكن داخل نطاق شركة. */
    protected ?int $companyId = null;

    /** تثبيت الشركة الحالية (يُستدعى في ResolveCompany أو الـ Seeder). */
    public function set(?int $companyId): void
    {
        $this->companyId = $companyId;
    }

    /** إرجاع معرّف الشركة الحالية (أو null). */
    public function id(): ?int
    {
        return $this->companyId;
    }

    /** هل يوجد سياق شركة مفعّل الآن؟ (تستخدمه Global Scope). */
    public function has(): bool
    {
        return $this->companyId !== null;
    }

    /** مسح السياق (مفيد بين المهام أو عند اختبار عدة شركات). */
    public function forget(): void
    {
        $this->companyId = null;
    }
}
