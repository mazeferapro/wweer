<?php

namespace App\Database\Factories;

class RoleFactory extends BaseFactory
{
    public function definition(): array
    {
        $name = $this->faker->lexify(str_repeat('?', random_int(3, 7)));

        return [
            'name' => ucfirst($name),
            'ingame_equivalent' => $name,
            'color' => $this->faker->hexColor(),
        ];
    }
}
