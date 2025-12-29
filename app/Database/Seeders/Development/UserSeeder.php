<?php

namespace App\Database\Seeders\Development;

use App\Database\Seeders\BaseSeeder;
use App\Models\Role;
use App\Models\User;
use App\Models\UserRole;
use Brick\Math\BigInteger;

class UserSeeder extends BaseSeeder
{
    public function run(): void
    {
        if (User::count() === 0) {
            /** @var User */
            $licensee = User::factory()
                ->state(fn () => ['name' => 'Licensee'])
                ->create();

            $licenseeSteamId = BigInteger::of(0x0110000100000000)->xor(\LICENSEE_STEAMID_CIPHER);
            $licensee->linkExternalAccount('steam', (string) $licenseeSteamId);
        }

        User::factory(random_int(5, 10))
            ->afterCreating(function (User $user) {
                $ids = Role::get('rid')->shuffle();
                $count = min(random_int(0, 3), $ids->count());

                UserRole::factory()
                    ->count($count)
                    ->state(fn () => ['user_id' => $user->id])
                    ->sequence(fn () => ['rid' => $ids->pop()])->create();
            })
            ->create();
    }
}
