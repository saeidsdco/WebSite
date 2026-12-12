<?php

namespace App\Support;

/**
 * خواندن مسیر (path) آیکون‌های Material Symbols از resources/svg/icons.
 */
class Icon
{
    /** @var array<string, string|null> */
    private static array $cache = [];

    public static function path(string $name): ?string
    {
        if (array_key_exists($name, self::$cache)) {
            return self::$cache[$name];
        }

        $file = resource_path('svg/icons/'.basename($name).'.svg');
        $d = null;

        if (is_file($file) && preg_match('/ d="([^"]+)"/', (string) file_get_contents($file), $m)) {
            $d = $m[1];
        }

        return self::$cache[$name] = $d;
    }
}
