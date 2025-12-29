<?php

namespace App\Models\Games;

use App\Models\StorePackageAction;
use App\Models\StorePackagePurchase;
use App\Models\User;

class GarrysMod extends SteamGame
{
    protected static string $name = 'Garry\'s Mod';
    protected static int $steamAppId = 4000;

    protected static bool $integration = true;

    public static function getConsoleCommands(): array
    {
        return [
            'role_grant' => static fn (User $user, string $group) => "ember setusergroup {$user->steamid64} {$group}",
            'kick' => static fn (User $user, string $reason) => "kickid {$user->steamid2} \"{$reason}\"",
        ];
    }

    public static function getStorePackageActions(): array
    {
        /**
         * Replace with visually similar characters:
         *   escaped double quotes since the (remote) console ignores escape sequences
         *   semicolons for gLua game.ConsoleCommand
         */
        $replaceCharacters = static fn ($string) => str_replace('\\"', '″', str_replace(';', ';', $string));

        return [
            'command' => [
                'type' => 'command',
                'resolver' => static fn (?string $payload, User $user, StorePackagePurchase $purchase) =>
                $replaceCharacters(static::interpolateAttributeExpressions($payload, $purchase, static::stringEscapeFactory("\"\x5C"))),
                'input' => [
                    'icon' => 'fa-solid fa-terminal',
                    'label' => 'Console command',
                    'type' => 'text',
                    'placeholder' => 'say {user.name} redeemed package {package.name}',
                ],
            ],
            'glua' => [
                'type' => 'glua',
                'resolver' => static::escapedAttributeResolverFactory("'\"\x5C"),
                'input' => [
                    'icon' => 'fa-solid fa-code',
                    'label' => 'Code (GLua)',
                    'type' => 'code',
                    'language' => 'lua',
                ],
            ],
            'darkrp_money' => [
                'type' => 'glua',
                'phases' => [StorePackageAction::PHASE_REDEEMABLE],
                'user_presence_required' => true,
                'resolver' => static fn (?string $payload, User $user) => static::resolvePlayerMetamethod($user, 'addMoney', $payload),
                'input' => [
                    'icon' => 'fa-solid fa-money-bill-wave',
                    'label' => 'DarkRP money',
                    'min' => 0,
                    'type' => 'number',
                ],
            ],
            'pointshop_points' => [
                'type' => 'glua',
                'phases' => [StorePackageAction::PHASE_REDEEMABLE],
                'requires_user_online' => true,
                'user_presence_required' => true,
                'resolver' => static fn (?string $payload, User $user) => static::resolvePlayerMetamethod($user, 'PS_GivePoints', $payload),
                'input' => [
                    'icon' => 'fa-solid fa-shopping-cart',
                    'label' => 'PointShop points',
                    'min' => 0,
                    'type' => 'number',
                ],
            ],
            'pointshop2_standard_points' => [
                'type' => 'glua',
                'phases' => [StorePackageAction::PHASE_REDEEMABLE],
                'user_presence_required' => true,
                'resolver' => static fn (?string $payload, User $user) => static::resolvePlayerMetamethod($user, 'PS2_AddStandardPoints', $payload),
                'input' => [
                    'icon' => 'fa-solid fa-shopping-cart',
                    'label' => 'Pointshop 2 standard points',
                    'min' => 0,
                    'type' => 'number',
                ],
            ],
            'pointshop2_premium_points' => [
                'type' => 'glua',
                'phases' => [StorePackageAction::PHASE_REDEEMABLE],
                'user_presence_required' => true,
                'resolver' => static fn (?string $payload, User $user) => static::resolvePlayerMetamethod($user, 'PS2_AddPremiumPoints', $payload),
                'input' => [
                    'icon' => 'fa-solid fa-shopping-cart',
                    'label' => 'Pointshop 2 premium points',
                    'min' => 0,
                    'type' => 'number',
                ],
            ],
            'spawn_weapon' => [
                'type' => 'glua',
                'phases' => [StorePackageAction::PHASE_ACTIVE],
                'resolver' => static fn (?string $payload, User $user) => static::resolvePlayerMetamethod($user, 'AddSpawnWeapon', "'{$payload}'"),
                'input' => [
                    'icon' => 'fa-solid fa-gun',
                    'label' => 'Spawn weapon',
                    'tooltip' => 'A weapon which is given on every spawn.',
                    'type' => 'text',
                    'placeholder' => 'weapon_ar2',
                ],
            ],
        ];
    }

    protected static function resolvePlayerMetamethod(User $user, string $method, ?string $arguments)
    {
        return "player.GetBySteamID64('{$user->steamid64}'):{$method}({$arguments})";
    }
}
