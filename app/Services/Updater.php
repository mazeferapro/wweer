<?php

namespace App\Services;

use App\Services\Database\Migrator;
use GuzzleHttp\Client;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Database\Capsule\Manager as DatabaseManager;
use Illuminate\Support\Collection;

class Updater
{
    protected const MARIADB_VERSION_MINIMUM = '10.5.10';
    protected const MYSQL_VERSION_MINIMUM = '5.7.9';
    protected const PHP_VERSION_MINIMUM = '7.4';

    protected array $dependencies;
    protected ConfigRepository $configRepository;
    protected DatabaseManager $db;

    public function __construct(ConfigRepository $configRepository, DatabaseManager $db)
    {
        $this->configRepository = $configRepository;
        $this->db = $db;

        $this->dependencies = [
            'extensions' => [
                'pdo_mysql' => 'PDO MySQL',
                'curl' => 'cURL',
                'dom' => 'Document Object Model',
                'simplexml' => 'SimpleXML',
            ],
            'write_permissions' => [
                \storage_path(),
            ],
        ];
    }

    protected function checkDatabase(): array
    {
        $results = [
            'connection' => [
                'name' => 'Database connection',
                'description' => 'Ensure that the database configuration is correct.',
                'fulfilled' => false,
            ],
        ];

        try {
            $connection = $this->db->getConnection();
            $connection->getPdo();
            $results['connection']['fulfilled'] = true;
        } catch (\Exception $exception) {
            $results['connection']['error'] = $exception->getMessage();

            return array_values($results);
        }

        $results['version'] = ['name' => 'Database version'];

        try {
            $versionString = $connection->select('SELECT VERSION() AS version')[0]->version ?? '';
        } catch (\Throwable $exception) {
            $results['version']['error'] = $exception->getMessage();
        }
        $versionParts = explode('-', $versionString ?? '');
        $version = Migrator::versionStringToInt($versionParts[0]);

        if (in_array('MariaDB', $versionParts)) {
            $dbmsName = 'MariaDB';
            $minimumVersion = static::MARIADB_VERSION_MINIMUM;
        } else {
            $dbmsName = 'MySQL';
            $minimumVersion = static::MYSQL_VERSION_MINIMUM;
        }

        $results['version'] = array_merge($results['version'], [
            'description' => sprintf('Upgrade to %s %s or above.', $dbmsName, $minimumVersion),
            'fulfilled' => $version >= Migrator::versionStringToInt($minimumVersion),
        ]);

        return array_values($results);
    }

    protected function checkSteamApiKey(): array
    {
        $result = [
            'name' => 'Steam API key',
            'description' => "Ensure that the Steam API key provided in the configuration is valid and there's no firewalls blocking the connection.",
        ];

        $steamApiKey = $this->configRepository->get('steam_api_key');

        try {
            $apiResponse = (new Client())->get("https://api.steampowered.com/ISteamWebAPIUtil/GetSupportedAPIList/v0001/?key=$steamApiKey");
            $apiInterfaces = new Collection(json_decode($apiResponse->getBody(), true)['apilist']['interfaces']);
            $result['fulfilled'] = $apiInterfaces->contains('name', 'ISteamUser');
        } catch (\Exception $exception) {
            $result['error'] = $exception->getMessage();
        }

        return $result;
    }

    public function checkDependencies(): array
    {
        $results = [];

        $results[] = [
            'name' => 'PHP >= ' . static::PHP_VERSION_MINIMUM,
            'description' => 'Upgrade to PHP ' . static::PHP_VERSION_MINIMUM . ' or above.',
            'fulfilled' => version_compare(PHP_VERSION, static::PHP_VERSION_MINIMUM) >= 0,
        ];

        foreach ($this->dependencies['extensions'] as $key => $name)
            $results[] = [
                'name' => "{$name} PHP extension",
                'fulfilled' => extension_loaded($key),
                'description' => "Install and enable the \"{$key}\" PHP extension.",
            ];

        $phpUser = function_exists('get_current_user') ? get_current_user() : '?';

        foreach ($this->dependencies['write_permissions'] as $path)
            $results[] = [
                'name' => "Write permission to <code>{$path}</code>",
                'fulfilled' => is_writable($path),
                'description' => "Set recursive ownership of the path to the user \"{$phpUser}\" and ensure the owner has write permissions.",
            ];

        if (extension_loaded('pdo_mysql'))
            array_push($results, ...$this->checkDatabase());

        array_push($results, $this->checkSteamApiKey());

        return $results;
    }

    public function dependenciesFulfilled(): bool
    {
        return array_product(array_map(
            static fn ($result) => $result['fulfilled'] ?? false,
            $this->checkDependencies()
        ));
    }
}
