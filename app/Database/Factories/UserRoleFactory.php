<?php

namespace App\Database\Factories;

class UserRoleFactory extends BaseFactory
{
    public function definition(): array
    {
        return [
            'user_id' => 1,
            'rid' => 1,
        ];
    }
}
