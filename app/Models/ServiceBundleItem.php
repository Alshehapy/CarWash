<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * سطر داخل الباقة: خدمة + كميتها.
 */
class ServiceBundleItem extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['quantity' => 'decimal:2'];
    }

    public function serviceBundle(): BelongsTo
    {
        return $this->belongsTo(ServiceBundle::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }
}
