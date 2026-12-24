<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * مصفوفة التوفر: هل خدمة معينة متاحة لفئة سيارة معينة؟
 * false = تظهر معطلة في الكاشير مع عبارة "غير متاحة لهذه الفئة".
 */
class ServiceVehicleClassAvailability extends Model
{
    protected $table = 'service_vehicle_class_availability';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_available' => 'boolean'];
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function vehicleClass(): BelongsTo
    {
        return $this->belongsTo(VehicleClass::class);
    }
}
