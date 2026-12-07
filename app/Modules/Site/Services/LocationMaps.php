<?php

namespace App\Modules\Site\Services;

use App\Modules\Clinic\Models\Location;

/**
 * Hărțile locațiilor de pe site (subsol, pagina unei locații) marcate cu data-location="<slug>" caută ce scrie în
 * Administrare → Locații → „Adresă pentru hartă”. Dacă Google pune acul greșit (ex. Sâncraiu de Mureș găsit în satul
 * Nazna), acolo se pot lipi coordonatele din Google Maps (latitudine, longitudine) și toate hărțile se corectează.
 */
final class LocationMaps
{
    /** @var array<string, string>|null */
    private static ?array $queries = null;

    public static function fix(string $html): string
    {
        if (! str_contains($html, 'data-location="')) {
            return $html;
        }
        self::$queries ??= Location::query()->whereNotNull('map_query')->pluck('map_query', 'slug')->all();

        return (string) preg_replace_callback('~<(iframe|a)\b[^>]*\bdata-location="([a-z0-9-]+)"[^>]*>~', function ($m) {
            $query = self::$queries[$m[2]] ?? null;
            if (! $query) {
                return $m[0];
            }

            return (string) preg_replace('~(maps\.google\.com/maps\?q=)[^&"]*~', '${1}'.rawurlencode($query), $m[0], 1);
        }, $html);
    }

    /** Pentru teste și după modificarea unei locații în aceeași cerere. */
    public static function forget(): void
    {
        self::$queries = null;
    }
}
