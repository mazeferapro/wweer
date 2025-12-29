<?php

namespace App\Services;

use App\Models\Server;
use Exception;
use GuzzleHttp\Client;
use Kekalainen\GameRQ\Exceptions\ConnectionException;
use Kekalainen\GameRQ\Query\QueryInterface;
use Psr\Http\Message\ResponseInterface;

class SteamWebApiQuery implements QueryInterface
{
    protected const GAME_SERVERS_SERVICE_API_BASE_URL = 'https://api.steampowered.com/IGameServersService/';
    protected const SERVER_LIST_ENDPOINT_PATH = 'GetServerList/v1/';

    protected static ?string $steamApiKey;

    protected string $address;
    protected int $port;

    protected Client $client;

    public static function setApiKey(string $steamApiKey): void
    {
        static::$steamApiKey = $steamApiKey;
    }

    public function connect(string $address, int $port, int $timeout = 1): void
    {
        if (!isset(static::$steamApiKey))
            throw new ConnectionException('The Steam API key is not set.');

        $server = $this->findServerModel($address, $port);

        $this->address = $server->resolveIpAddress();
        $this->port = $server->port;

        $this->client = new Client([
            'base_uri' => static::GAME_SERVERS_SERVICE_API_BASE_URL,
            'read_timeout' => $timeout,
        ]);
    }

    public function disconnect(): void
    {
    }

    public function info(): array
    {
        $response = $this->httpGet(static::SERVER_LIST_ENDPOINT_PATH, ['query' => [
            'filter' => "gameaddr\\{$this->address}:{$this->port}",
        ]]);

        if ($response->getStatusCode() !== 200)
            throw new Exception('No data.');

        $body = $response->getBody();
        $data = json_decode($body);

        if (!isset($data->response->servers))
            throw new Exception('No servers in response data.');

        $server = $data->response->servers[0];

        return [
            'map' => $server->map,
            'players' => $server->players,
            'maxplayers' => $server->max_players,
        ];
    }

    protected function findServerModel(string $address, int $queryPort): Server
    {
        return ConnectionException::wrap(
            fn () => Server::where([
                'address' => $address,
                'query_port' => $queryPort
            ])->firstOrFail()
        );
    }

    protected function httpGet(string $uri, array $options): ResponseInterface
    {
        $options = array_merge_recursive(
            $options,
            ['query' => ['key' => static::$steamApiKey]]
        );

        return ConnectionException::wrap(
            fn () => $this->client->get($uri, $options)
        );
    }
}
