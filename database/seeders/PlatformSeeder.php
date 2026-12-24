<?php

namespace Database\Seeders;

use App\Models\PlatformUser;
use Illuminate\Database\Seeder;

class PlatformSeeder extends Seeder
{
    public function run(): void
    {
        PlatformUser::updateOrCreate(
            ['email' => 'admin@lamaa.sa'],
            [
                'name' => 'مالك المنصة',
                'password' => 'password',
                'is_super' => true,
                'is_active' => true,
            ]
        );

        PlatformUser::updateOrCreate(
            ['email' => 'support@lamaa.sa'],
            [
                'name' => 'فريق الدعم الفني',
                'password' => 'password',
                'is_super' => false,
                'permissions' => ['companies.view', 'companies.impersonate', 'support.view'],
                'is_active' => true,
            ]
        );
    }
}
