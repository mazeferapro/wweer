<?php

namespace App\Providers;

use Ahc\Jwt\JWT;
use App\Models\Setting;

class CryptographyServiceProvider extends BaseServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(
            JWT::class,
            static fn () => new JWT(static::getJwtSecret())
        );
    }

    /**
     * Returns a secret for signing JWTs.
     */
    protected static function getJwtSecret(): string
    {
        return Setting::firstOrCreate([
            'setting' => 'jwt_secret',
            'category' => 'general'
        ], [
            // Generate a secret on demand.
            'value' => bin2hex(random_bytes(256))
        ])->value;
    }
}
