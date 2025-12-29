<?php

namespace App\Database\Seeders\Production;

use App\Database\Seeders\BaseSeeder;
use App\Models\Setting;
use App\Models\User;

class ProductionSeeder extends BaseSeeder
{
    public function run(): void
    {
        if (User::count() !== 0)
            return;

        foreach ([
            'appearance' => [
                'color_scheme' => 'user_preference',
            ],
            'general' => [
                'footer_enabled' => 1,
                'home_enabled' => 1,
                'navbar_style' => 'centered',
                'primary_auth_provider' => 'steam',
            ],
            'landing' => [
                'display_community' => 1,
            ],
            'store' => [
                'currency' => 'USD',
            ],
        ] as $category => $settings)
            foreach ($settings as $key => $value)
                Setting::firstOrCreate([
                    'setting' => $key,
                    'category' => $category,
                ], ['value' => $value]);
    }
}
