<?php

namespace App\Models\Games;

use App\Models\User;
use Kekalainen\GameRQ\Rcon\WebSocketRcon;

class Rust extends SteamGame
{
    protected static string $name = 'Rust';
    protected static int $steamAppId = 252490;

    protected static bool $integration = true;

    protected static ?string $rconClass = WebSocketRcon::class;

    public static function getConsoleCommands(): array
    {
        return [
            'role_grant' => static fn (User $user, string $role) => "oxide.usergroup add {$user->steamid64} {$role}",
            'role_revoke' => static fn (User $user, string $role) => "oxide.usergroup remove {$user->steamid64} {$role}",
            'kick' => static fn (User $user, string $reason) => "kick {$user->steamid64} \"{$reason}\"",
        ];
    }

    public static function getStorePackageActions(): array
    {
        return [
            'command' => [
                'type' => 'command',
                'resolver' => static::escapedAttributeResolverFactory("'\""),
                'input' => [
                    'icon' => 'fa-solid fa-terminal',
                    'label' => 'Console command',
                    'type' => 'text',
                    'placeholder' => 'inventory.giveto {user.steamid64} metal.refined 100',
                ],
            ],
        ];
    }
}
