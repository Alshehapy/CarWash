<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * خدمة (غسيل، تلميع، حماية...).
 *
 * - priceFor(): محرك التسعير المختلط: يبحث عن أفضل سعر مطابق
 *   (فرع+فئة) ثم (فئة) ثم (فرع) ثم سعر موحد.
 * - isAvailableFor(): هل الخدمة مسموحة لهذه الفئة (مصفوفة التوفر).
 * - estimatedCostFor(): التكلفة التقديرية من وصفة المواد.
 */
class Service extends Model
{
    use BelongsToCompany;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'show_online' => 'boolean',
            'duration_minutes' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ServiceCategory::class, 'category_id');
    }

    public function prices(): HasMany
    {
        return $this->hasMany(ServicePrice::class);
    }

    public function materials(): HasMany
    {
        return $this->hasMany(ServiceMaterial::class);
    }

    public function availability(): HasMany
    {
        return $this->hasMany(ServiceVehicleClassAvailability::class);
    }

    public function bundles(): BelongsToMany
    {
        return $this->belongsToMany(ServiceBundle::class, 'service_bundle_items');
    }

    /**
     * Resolve the effective price for a vehicle class and branch.
     * Precedence: branch + class > branch > class > uniform.
     */
    public function priceFor(?int $vehicleClassId, ?int $branchId = null): float
    {
        $query = $this->prices();

        $price = (clone $query)
            ->where('vehicle_class_id', $vehicleClassId)
            ->where('branch_id', $branchId)
            ->value('price');

        if ($price === null) {
            $price = (clone $query)
                ->where('vehicle_class_id', $vehicleClassId)
                ->whereNull('branch_id')
                ->value('price');
        }

        if ($price === null) {
            $price = (clone $query)
                ->where('branch_id', $branchId)
                ->whereNull('vehicle_class_id')
                ->value('price');
        }

        if ($price === null) {
            $price = (clone $query)
                ->whereNull('vehicle_class_id')
                ->whereNull('branch_id')
                ->value('price');
        }

        return (float) ($price ?? 0);
    }

    public function isAvailableFor(?int $vehicleClassId): bool
    {
        $row = $this->availability()->where('vehicle_class_id', $vehicleClassId)->first();

        return $row === null || $row->is_available;
    }

    /**
     * Estimate the material cost of this service for a vehicle class at a branch.
     */
    public function estimatedCostFor(?int $vehicleClassId, ?int $branchId = null): float
    {
        $rows = $this->materials()->where('vehicle_class_id', $vehicleClassId)->get();

        if ($rows->isEmpty()) {
            $rows = $this->materials()->whereNull('vehicle_class_id')->get();
        }

        $total = 0.0;

        foreach ($rows as $row) {
            $item = $row->item;

            if (! $item) {
                continue;
            }

            $avg = $branchId
                ? (float) (StockBalance::query()
                    ->where('branch_id', $branchId)
                    ->where('item_id', $item->id)
                    ->value('avg_cost') ?? 0)
                : 0.0;

            $unitCost = $avg > 0 ? $avg : (float) $item->cost_price;

            $total += (float) $row->quantity * $unitCost;
        }

        return round($total, 2);
    }
}
