<?php

namespace App\Models\Concerns;

use App\Models\Company;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * trait: ينتمي إلى شركة (BelongsToCompany).
 *
 * يُضاف لكل نموذج بياناته خاصة بشركة (فواتير، عملاء، مخزون...).
 * يقوم تلقائياً بشيئين:
 * 1) إضافة Global Scope: كل قراءة/تعديل/حذف تُقيّد بـ company_id للشركة الحالية.
 * 2) عند إنشاء سجل جديد: تعبئة company_id تلقائياً من السياق الحالي.
 *
 * بهذا لا يحتاج المطوّر لكتابة where('company_id', ...) في كل استعلام،
 * ويستحيل تسريب بيانات شركة لشركة أخرى.
 */
trait BelongsToCompany
{
    /** تهيئة الـ trait عند إقلاع النموذج (Laravel ينادي boot{TrairName}). */
    public static function bootBelongsToCompany(): void
    {
        // (1) النطاق العام: يضيف شرط company_id على كل استعلام.
        static::addGlobalScope('company', function (Builder $builder): void {
            $context = app(TenantContext::class);

            if ($context->has()) {
                $builder->where(
                    $builder->getModel()->getTable().'.company_id',
                    $context->id()
                );
            }
        });

        // (2) قبل الحفظ: إن لم تُمرّر company_id صراحةً نأخذها من السياق.
        static::creating(function ($model): void {
            $context = app(TenantContext::class);

            if (empty($model->company_id) && $context->has()) {
                $model->company_id = $context->id();
            }
        });
    }

    /** علاقة النموذج بالشركة المالكة. */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
