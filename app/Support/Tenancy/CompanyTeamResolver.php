<?php

namespace App\Support\Tenancy;

use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Contracts\PermissionsTeamResolver;

/**
 * ربط نظام الصلاحيات (Spatie) بسياق الشركة.
 *
 * حزمة Spatie تدعم "Teams": كل دور/صلاحية مرتبطة بـ team_id.
 * هنا جعلنا team_id = company_id، أي أن أدوار كل شركة معزولة عن غيرها.
 *
 * لماذا لا يوجد Constructor بحقن تلقائي؟
 * لأن Spatie ينشئ هذا الكلاس بـ new مباشرة بدون حاوية الخدمات،
 * لذلك نقرأ TenantContext عند الحاجة عبر app().
 */
class CompanyTeamResolver implements PermissionsTeamResolver
{
    /**
     * تعيين "فريق" الصلاحيات الحالي (نستخدمه لتغيير الشركة النشطة).
     * يقبل رقمًا أو موديلًا (نأخذ مفتاحه الأساسي).
     */
    public function setPermissionsTeamId(int|string|Model|null $id): void
    {
        if ($id instanceof Model) {
            $id = $id->getKey();
        }

        $this->context()->set($id === null ? null : (int) $id);
    }

    /** إرجاع معرّف الفريق (الشركة) الحالي الذي تقرأه Spatie. */
    public function getPermissionsTeamId(): int|string|null
    {
        return $this->context()->id();
    }

    /** جلب سياق الشركة من الحاوية (Lazy) بدل حقنه في Constructor. */
    protected function context(): TenantContext
    {
        return app(TenantContext::class);
    }
}
