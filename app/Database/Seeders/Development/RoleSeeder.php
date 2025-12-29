<?php

namespace App\Database\Seeders\Development;

use App\Database\Seeders\BaseSeeder;
use App\Models\Role;

class RoleSeeder extends BaseSeeder
{
    public function run(): void
    {
        Role::factory(random_int(5, 7))
            ->sequence($this->orderSequence(Role::count()))
            ->create();
    }
}
