<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * فئة السيارة (سيدان/SUV/بيك آب...) وتُستخدم في التسعير ومصفوفة التوفر.
 */
class VehicleClass extends Model
{
    use BelongsToCompany;

    protected $guarded = [];

    public function services(): HasMany
    {
        return $this->hasMany(ServicePrice::class);
    }

    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class);
    }

    public function getNameAttribute(): string
    {
        return $this->name_ar;
    }
}
