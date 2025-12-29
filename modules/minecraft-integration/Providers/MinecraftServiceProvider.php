<?php

namespace Modules\MinecraftIntegration\Providers;

use App\Models\AuthProvider;
use App\Models\Server;
use App\Models\User;
use App\Models\UserExternalAccount;
use App\Providers\ModuleServiceProvider;
use App\Services\Auth;
use App\Services\GameIntegration;
use Modules\MinecraftIntegration\Models\Games\Minecraft;

class MinecraftServiceProvider extends ModuleServiceProvider
{
    protected const GAME_IDENTIFIER = 'minecraft';

    public function boot(): void
    {
        $this->registerAuthProvider();
        $this->registerGame();

        $this->extendUserModel();
    }

    protected function registerAuthProvider(): void
    {
        $authProvider = (new AuthProvider)
            ->setIdentifier(static::GAME_IDENTIFIER)
            ->setName('Minecraft')
            ->setIconClass('fa-brands fa-microsoft')
            ->setLinkCommand(
                static fn (User $user) => $user->getExternalAccount(static::GAME_IDENTIFIER) ? null :
                    '/link ' . GameIntegration::getMergeToken($user)
            )
            ->setCondition(
                static fn () => UserExternalAccount::where('source_id', static::GAME_IDENTIFIER)->exists()
            );

        Auth::registerProvider($authProvider);
    }

    protected function registerGame(): void
    {
        Server::setGame(static::GAME_IDENTIFIER, Minecraft::class);
    }

    protected function extendUserModel(): void
    {
        User::macro(
            'getMinecraftUuidAttribute',
            fn () => !($this instanceof User) ?: $this->getExternalAccountId('minecraft')
        );

        User::registerAvatarSource(
            static::GAME_IDENTIFIER,
            static fn (User $user): ?string => ($uuid = $user->getExternalAccountId(static::GAME_IDENTIFIER)) ?
                "https://crafatar.com/avatars/{$uuid}?size=184&overlay=true" : null
        );
    }
}
