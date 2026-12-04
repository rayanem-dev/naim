<?php
/** CORS limité aux domaines *.jawladev.com (HTTPS). */
class Cors
{
    public static function autorise(?string $origine): bool
    {
        return $origine !== null && (bool)preg_match('~^https://(?:[a-z0-9-]+\.)*jawladev\.com$~', $origine);
    }

    /** @return array [autorisé, en-têtes] ; sans Origin (même origine, serveur) : autorisé sans en-tête CORS. */
    public static function en_tetes(?string $origine): array
    {
        if ($origine === null || $origine === '') { return [true, []]; }
        if (!self::autorise($origine)) { return [false, []]; }
        return [true, [
            'Access-Control-Allow-Origin' => $origine, 'Vary' => 'Origin',
            'Access-Control-Allow-Methods' => 'POST, GET, OPTIONS', 'Access-Control-Allow-Headers' => 'Content-Type', 'Access-Control-Max-Age' => '86400',
        ]];
    }
}
