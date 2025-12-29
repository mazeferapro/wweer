<?php

namespace App\Database\Factories;

class UserFactory extends BaseFactory
{
    public function definition(): array
    {
        return [
            'name' => $this->faker->userName(),
            'avatar' => $this->faker->imageUrl(200, 200),
        ];
    }
}
