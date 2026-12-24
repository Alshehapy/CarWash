<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * مستخدم لوحة المنصة (حارس platform المنفصل).
 * is_super = صلاحيات مطلقة، وإلا تُقرأ صلاحياته من عمود permissions.
 */
class PlatformUser extends Authenticatable
{
    use Notifiable;

    protected $guarded = [];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'is_super' => 'boolean',
            'is_active' => 'boolean',
            'permissions' => 'array',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function can($ability, $arguments = []): bool
    {
        if ($this->is_super) {
            return true;
        }

        return in_array($ability, $this->permissions ?? [], true);
    }
}
