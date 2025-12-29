<?php

namespace App\Providers;

use App\Models\AuthProvider;
use App\Models\Setting;
use App\Services\Auth;
use Hybridauth\Provider\Discord;
use Hybridauth\Provider\Steam;
use Illuminate\Contracts\Config\Repository as ConfigRepository;

class AuthServiceProvider extends BaseServiceProvider
{
    protected $listen = [
        \App\Events\Auth\Authenticated::class => [\App\Listeners\Auth\AddUserToDiscordGuild::class],
    ];

    public function boot(): void
    {
        $authProviders = [];

        $authProviders[] = (new AuthProvider)
            ->setIdentifier('discord')
            ->setName('Discord')
            ->setIconClass('fa-brands fa-discord')
            ->setAdapter(Discord::class)
            ->setAdapterConfig(static fn (ConfigRepository $config) => [
                'keys' => [
                    'key' => $config['discord_api']['client_id'],
                    'secret' => $config['discord_api']['client_secret'],
                ],
                'scope' => (!empty($config['discord_api']['bot_token']) && !empty($config['discord_api']['guild_id'])) ?
                    'identify email guilds.join' : 'identify email',
            ])
            ->setCondition(
                static fn (ConfigRepository $config) => !empty($config->get('discord_api')['client_secret'])
            );

        $authProviders[] = (new AuthProvider)
            ->setIdentifier('steam')
            ->setName('Steam')
            ->setIconClass('fa-brands fa-steam')
            ->setAdapter(Steam::class)
            ->setButtonImageUrl(
                static fn () => !Setting::getByCategory('appearance')->get('modifier_auth_branding_uniform') ?
                    'https://community.steamstatic.com/public/images/signinthroughsteam/sits_01.png' : null
            );

        foreach ($authProviders as $authProvider)
            Auth::registerProvider($authProvider);
    }

    public function register(): void
    {
        $this->app->singleton(Auth::class);
        $this->app->alias(Auth::class, 'auth');
    }
}
