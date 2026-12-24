<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * تصنيف الخدمات (غسيل خارجي/تلميع/حماية...) لعرضها مجمّعة في الكاشير.
 */
class ServiceCategory extends Model
{
    use BelongsToCompany;

    protected $guarded = [];

    public function services(): HasMany
    {
        return $this->hasMany(Service::class, 'category_id');
    }
}
