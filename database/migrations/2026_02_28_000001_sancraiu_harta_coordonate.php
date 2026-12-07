<?php

use App\Modules\Clinic\Models\Location;
use App\Modules\Cms\Models\Page;
use App\Modules\Cms\Services\PageService;
use App\Modules\Site\Services\PageCache;
use Illuminate\Database\Migrations\Migration;

/**
 * Sâncraiu de Mureș: Google punea acul în satul Nazna și după adresa cu codul poștal (aceeași comună, același cod).
 * Harta folosește acum punctul exact al clădirii de pe str. Principală nr. 98, la giratoriu, după OpenStreetMap
 * (46.5510076, 24.526374). Se schimbă doar dacă „Adresă pentru hartă” din Administrare → Locații este încă una dintre
 * valorile puse automat (sau goală): ce a scris clinica acolo rămâne. Pe pagini se înlocuiește doar adresa hărții, în
 * versiunile publicate fără ciorne. Fără clase noi: migrarea rulează cu codul vechi.
 */
return new class extends Migration
{
    private const COORDS = '46.5510076, 24.526374';

    private const AUTO = ['Strada Principală 98, Sâncraiu de Mureș', 'Strada Principală 98, 547525 Sâncraiu de Mureș, județul Mureș, România'];

    public function up(): void
    {
        $location = Location::where('slug', 'sancraiu-de-mures')->first();
        if ($location && (in_array((string) $location->map_query, self::AUTO, true) || trim((string) $location->map_query) === '')) {
            $location->map_query = self::COORDS;
            $location->save();
        }

        $search = $replace = [];
        foreach (self::AUTO as $old) {
            $search[] = rawurlencode($old);
            $replace[] = rawurlencode(self::COORDS);
            $search[] = 'data-map-address="'.$old.'"';
            $replace[] = 'data-map-address="'.self::COORDS.'"';
        }

        $pages = app(PageService::class);
        foreach (['/medicina-de-familie-sancraiu-de-mures', '/locatii', Page::FOOTER_PATH] as $path) {
            $page = Page::where('path', $path)->with('publishedVersion')->first();
            $version = $page?->publishedVersion;
            if (! $version || $page->current_version_id !== $page->published_version_id) {
                continue; // o ciornă nepublicată nu se atinge
            }
            $blocks = $version->blocks;
            $changed = false;
            foreach ($blocks as $i => $b) {
                if (! is_string($b['html'] ?? null)) {
                    continue;
                }
                $html = str_replace($search, $replace, $b['html']);
                // Hărțile și linkurile Sâncraiu urmează de acum „Adresă pentru hartă” din panou (data-location).
                $html = (string) preg_replace_callback('~<(iframe|a)\b(?![^>]*\bdata-location=)([^>]*maps\.google\.com/maps\?q='.preg_quote(rawurlencode(self::COORDS), '~').'[^>]*)>~',
                    fn ($m) => '<'.$m[1].' data-location="sancraiu-de-mures"'.$m[2].'>', $html);
                if ($html !== $b['html']) {
                    $blocks[$i]['html'] = $html;
                    $changed = true;
                }
            }
            if ($changed) {
                $new = $pages->saveVersion($page, $blocks, (array) $version->seo, (array) $version->settings, null, null, 'Harta Sâncraiu de Mureș: punctul exact de la giratoriu');
                $pages->publish($page->fresh(), $new, null);
            }
        }
        PageCache::flush();
    }

    public function down(): void {}
};
