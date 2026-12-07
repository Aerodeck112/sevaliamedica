<?php

use App\Modules\Clinic\Models\Location;
use App\Modules\Cms\Models\Page;
use App\Modules\Cms\Services\PageService;
use Illuminate\Database\Migrations\Migration;

/**
 * Sâncraiu de Mureș: harta căuta „Strada Principală 98, Sâncraiu de Mureș” și Google o găsea în satul Nazna (aceeași
 * comună, are și ea o stradă Principală). Căutarea primește codul poștal al localității Sâncraiu de Mureș (547525),
 * județul și țara — pe pagina locației, pe /locatii și în Clinică → Locații. Doar textul hărții se înlocuiește;
 * restul paginii (inclusiv editările din CMS) rămâne. Fără clase noi: migrarea rulează cu codul vechi.
 */
return new class extends Migration
{
    private const OLD = 'Strada Principală 98, Sâncraiu de Mureș';

    private const NEW = 'Strada Principală 98, 547525 Sâncraiu de Mureș, județul Mureș, România';

    public function up(): void
    {
        Location::where('slug', 'sancraiu-de-mures')->where('map_query', self::OLD)->update(['map_query' => self::NEW]);

        $pages = app(PageService::class);
        $search = [rawurlencode(self::OLD), 'data-map-address="'.self::OLD.'"'];
        $replace = [rawurlencode(self::NEW), 'data-map-address="'.self::NEW.'"'];
        foreach (['/medicina-de-familie-sancraiu-de-mures', '/locatii'] as $path) {
            $page = Page::where('path', $path)->with('publishedVersion')->first();
            $version = $page?->publishedVersion;
            if (! $version || $page->current_version_id !== $page->published_version_id) {
                continue; // o ciornă nepublicată nu se atinge
            }
            $blocks = $version->blocks;
            $changed = false;
            foreach ($blocks as $i => $b) {
                if (is_string($b['html'] ?? null) && str_contains($b['html'], rawurlencode(self::OLD))) {
                    $html = str_replace($search, $replace, $b['html']);
                    // Harta și linkul iau de acum adresa din Administrare → Locații (vezi LocationMaps).
                    $html = str_replace(
                        ['<iframe class="s_map_embedded o_not_editable" src="https://maps.google.com/maps?q='.rawurlencode(self::NEW), '<a href="https://maps.google.com/maps?q='.rawurlencode(self::NEW)],
                        ['<iframe class="s_map_embedded o_not_editable" data-location="sancraiu-de-mures" src="https://maps.google.com/maps?q='.rawurlencode(self::NEW), '<a data-location="sancraiu-de-mures" href="https://maps.google.com/maps?q='.rawurlencode(self::NEW)],
                        $html);
                    $blocks[$i]['html'] = $html;
                    $changed = true;
                }
            }
            if ($changed) {
                $new = $pages->saveVersion($page, $blocks, (array) $version->seo, (array) $version->settings, null, null, 'Harta Sâncraiu de Mureș: adresa exactă (cod poștal 547525)');
                $pages->publish($page->fresh(), $new, null);
            }
        }
    }

    public function down(): void {}
};
