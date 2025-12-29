<?php

namespace Modules\LoadingScreens\Models;

use App\Models\User;
use App\Models\UserExternalAccount;
use Illuminate\Database\Capsule\Manager as DB;

class LoadingScreenUser extends User
{
    public $table = 'users';

    public function darkRpPlayer()
    {
        return $this->hasOne(DarkRpPlayer::class, 'uid', 'steamid64');
    }

    public function pointshopPlayer()
    {
        return $this->hasOne(PointshopPlayer::class, 'uniqueid', 'uniqueid');
    }

    public function getPointshop2WalletAttribute()
    {
        return DB::connection('pointshop2')
            ->table('libk_player')
            ->join('ps2_wallet', 'libk_player.id', '=', 'ps2_wallet.ownerId')
            ->select('ps2_wallet.points', 'ps2_wallet.premiumPoints')
            ->where('libk_player.steam64', '=', $this->steamid64)
            ->first();
    }

    /**
     * @return static
     */
    public static function firstOrNewBySteamAccount(string $steamid)
    {
        $user = static::externalAccountLinked('steam', $steamid)->first();

        if (!$user) {
            $user = new static();

            $user->externalAccounts->add(
                new UserExternalAccount([
                    'source_id' => 'steam',
                    'external_account_id' => $steamid,
                ])
            );
        }

        return $user;
    }
}
