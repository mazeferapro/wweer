<?php

namespace App\Services;

use Ahc\Jwt\JWT;
use FilesystemIterator;
use Illuminate\Container\Container;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

class Helpers
{
    static function removeRecursively(string $dir): void
    {
        if (file_exists($dir)) {
            foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST) as $path) {
                $pN = $path->getPathname();
                !$path->isDir() || $path->isLink() ? unlink($pN) : rmdir($pN);
            }
        }
    }

    static function whitelist_keys(array $array, array $wlKeys): array
    {
        $filteredNested = []; // temp array for multidimensional arrays

        $array = array_filter(
            $array,
            function ($v, $k) use ($wlKeys, &$filteredNested, $array) {
                if (is_array($v) && !in_array($k, $wlKeys)) { // handle multidimensional keys
                    if (is_numeric($k) && in_array('*', array_keys($wlKeys))) { // handle wildcard for multiple nested arrays on the same level
                        foreach ($array as $elK => $el) // iterate over all arrays on this level using the same filter rules
                            $filteredNested[$elK] = self::whitelist_keys($el, $wlKeys['*']);
                    } else if (isset($wlKeys[$k])) {
                        $filteredNested[$k] = self::whitelist_keys($v, $wlKeys[$k]);
                    }
                    return false;
                } else {
                    return in_array($k, $wlKeys); // include value if its key is part of the whitelist
                }
            },
            ARRAY_FILTER_USE_BOTH
        );

        foreach ($filteredNested as $k => $v)
            $array[$k] = $v;

        return $array;
    }

    /**
     * @deprecated 2.14.0 Get the instance from the container instead.
     */
    static function jwt(): JWT
    {
        return Container::getInstance()
            ->get(JWT::class);
    }

    static function getPhpInfo(): string
    {
        ob_start();
        phpinfo();
        $phpinfo = ob_get_contents();
        ob_end_clean();

        return $phpinfo;
    }
}
