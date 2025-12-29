<?php

namespace App\Database\Seeders\Development;

use App\Database\Seeders\BaseSeeder;
use App\Models\Role;

class DevelopmentSeeder extends BaseSeeder
{
    public function run(): void
    {
        if (Role::count() === 0) {
            $this->call(RoleSeeder::class);
            $this->call(UserSeeder::class);
        }
    }
}
