<?php

namespace App\Support;

class LikeQuery
{
    /**
     * Trim the raw search query and limit it to 100 characters.
     */
    public static function normalize(?string $q): string
    {
        return mb_substr(trim((string) $q), 0, 100);
    }

    /**
     * Escape LIKE wildcards (%, _, \) so they are matched literally.
     */
    public static function escape(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }

    /**
     * Wrap an escaped search string in %...% for a contains LIKE query.
     */
    public static function containsPattern(string $value): string
    {
        return '%' . self::escape($value) . '%';
    }
}
