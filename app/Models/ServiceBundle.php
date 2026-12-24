<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * باقة خدمات مجمعة تُباع بسعر إجمالي مخفض عن مجموع أسعار خدماتها.
 */
class ServiceBundle extends Model
{
    use BelongsToCompany;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['price' => 'decimal:2', 'is_active' => 'boolean'];
    }

    public function items(): HasMany
    {
        return $this->hasMany(ServiceBundleItem::class);
    }

    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class, 'service_bundle_items')
            ->withPivot('quantity')
            ->withTimestamps();
    }
}
