<?php

namespace App\Listeners\Auth;

use App\Events\Auth\Authenticated as Event;
use GuzzleHttp\Client;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Psr\Log\LoggerInterface;

class AddUserToDiscordGuild
{
    protected ConfigRepository $config;
    protected LoggerInterface $logger;

    public function __construct(ConfigRepository $config, LoggerInterface $logger)
    {
        $this->config = $config;
        $this->logger = $logger;
    }

    public function handle(Event $event)
    {
        if ($event->provider !== 'discord')
            return;

        $botToken = $this->config['discord_api']['bot_token'] ?? null;
        $guildId = $this->config['discord_api']['guild_id'] ?? null;

        if (empty($botToken) || empty($guildId))
            return;

        try {
            $memberId = $event->adapter->getUserProfile()->identifier;

            (new Client(['timeout' => 3]))
                ->put("https://discord.com/api/guilds/{$guildId}/members/{$memberId}", [
                    'headers' => [
                        'Authorization' => "Bot {$botToken}",
                        'Content-Type' => 'application/json',
                    ],
                    'body' => json_encode(['access_token' => $event->adapter->getAccessToken()['access_token']]),
                ]);
        } catch (\Throwable $throwable) {
            $this->logger->error('Adding Discord guild member failed', ['exception' => $throwable]);
        }
    }
}
