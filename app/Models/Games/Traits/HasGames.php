<?php

namespace App\Models\Games\Traits;

use App\Models\Games\Game;
use Illuminate\Support\Collection;

trait HasGames
{
    protected static Collection $games;

    public function getGame(): ?Game
    {
        $game = static::getGames()[$this->game] ?? null;

        if (!isset($game))
            return null;

        return new $game;
    }

    public static function getGames(): Collection
    {
        return static::$games ?? new Collection();
    }

    public static function setGame(string $identifier, string $game): void
    {
        if (!isset(static::$games))
            static::$games = new Collection();

        static::$games[$identifier] = $game;
    }
}
