<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Collection;

class Appearance
{
    protected const COLORS = [
        'primary' => [
            'light' => 'FD746C',
            'dark' => '272C30',
        ],
        'secondary' => [
            'light' => 'FF9068',
            'dark' => '6C757D',
        ],
        'background_page' => [
            'light' => 'FFFFFF',
            'dark' => '222222',
        ],
        'background_primary' => [
            'light' => 'FFFFFF',
            'dark' => '343A40',
        ],
        'background_secondary' => [
            'light' => '222222',
            'dark' => '212529',
        ],
    ];

    protected const BRANDING = [
        'community_logo',
        'background_image',
        'favicon',
    ];

    /**
     * Returns (a subset of) the appearnce settings as a collection
     * populated with fallback values.
     */
    public static function get(): Collection
    {
        $appearanceSettings = Setting::getByCategory('appearance');

        $theme = new Collection();

        foreach (array_keys(static::COLORS) as $colorName) {
            $settingKey = "color_{$colorName}";

            $light = $appearanceSettings->get($settingKey, '#' . static::COLORS[$colorName]['light']);
            $dark = $appearanceSettings->get("{$settingKey}_dark", '#' . static::COLORS[$colorName]['dark']);

            $theme->put("{$settingKey}_hex", [
                'light' => $light,
                'dark' => $dark,
            ]);

            $theme->put($settingKey, [
                'light' => static::hexToRgbStr($light),
                'dark' => static::hexToRgbStr($dark),
            ]);
        }


        foreach (static::BRANDING as $settingKey) {
            $light = $appearanceSettings->get($settingKey);
            $dark = $appearanceSettings->get("{$settingKey}_dark", $light);

            $theme->put($settingKey, [
                'light' => $light,
                'dark' => $dark,
            ]);
        }

        return $theme;
    }

    /**
     * Returns a comma-delimited RGB color string
     * corresponding to the given hexadecimal color.
     */
    protected static function hexToRgbStr(string $hex): string
    {
        return implode(',', sscanf($hex, '#%02x%02x%02x'));
    }
}
