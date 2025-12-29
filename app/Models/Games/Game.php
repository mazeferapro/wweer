<?php

namespace App\Models\Games;

use App\Models\Games\Traits\HasStorePackageActions;
use Kekalainen\GameRQ\Query\QueryInterface;
use Kekalainen\GameRQ\Rcon\RconInterface;

abstract class Game
{
    use HasStorePackageActions;

    protected static string $name;
    protected static string $imageUrl;

    protected static bool $integration = false;
    protected static string $accountSourceId;

    protected static ?string $tcpQueryClass = null;
    protected static ?string $udpQueryClass = null;

    protected static ?string $rconClass = null;

    public static function getName(): string
    {
        return static::$name;
    }

    public static function getImageUrl(): string
    {
        return static::$imageUrl;
    }

    /**
     * Returns whether there is an integration plugin for the game.
     */
    public static function hasIntegration(): bool
    {
        return static::$integration;
    }

    /**
     * Returns the identifier of the user account source for the game.
     */
    public static function getAccountSourceId(): string
    {
        return static::$accountSourceId;
    }

    /**
     * Returns a query class name for the game.
     */
    public static function getQueryClass(bool $preferTcp = false): ?string
    {
        $queryClass = $preferTcp
            ? static::$tcpQueryClass ?? static::$udpQueryClass
            : static::$udpQueryClass ?? static::$tcpQueryClass;

        if (!isset($queryClass) || !is_a($queryClass, QueryInterface::class, true))
            return null;

        return $queryClass;
    }

    /**
     * Returns an instance of a query class for the game.
     */
    public static function getQuery(bool $preferTcp = false): ?QueryInterface
    {
        if (!($queryClass = static::getQueryClass($preferTcp)))
            return null;

        return new $queryClass;
    }

    /**
     * Overrides the specified query class for games
     * sharing the static property declaration.
     */
    public static function setQueryClass(?string $class, bool $tcp = false)
    {
        $tcp ? static::$tcpQueryClass = $class
            : static::$udpQueryClass = $class;
    }

    /**
     * Returns the remote console class name for the game.
     */
    public static function getRconClass(): ?string
    {
        if (
            !isset(static::$rconClass) ||
            !is_a(static::$rconClass, RconInterface::class, true)
        )
            return null;

        return static::$rconClass;
    }

    /**
     * Returns an instance of the remote console class for the game.
     */
    public static function getRcon(): ?RconInterface
    {
        if (!($rconClass = static::getRconClass()))
            return null;

        return new $rconClass;
    }

    /**
     * Returns the console commands for the game
     * as an array of callables keyed by the command identifier.
     */
    public static function getConsoleCommands(): array
    {
        return [];
    }

    /**
     * Resolves the requested console command for the game.
     */
    public static function getConsoleCommand(string $name, ...$args): ?string
    {
        $callable = static::getConsoleCommands()[$name] ?? null;

        if (!is_callable($callable))
            return null;

        return $callable(...$args);
    }

    /**
     * Returns an array representation of the game.
     */
    public static function toArray(): array
    {
        return [
            'name' => static::getName(),
            'image' => static::getImageUrl(),
            'integration' => static::hasIntegration(),
            'query' => static::getQueryClass(),
            'rcon' => static::getRconClass(),
        ];
    }
}
