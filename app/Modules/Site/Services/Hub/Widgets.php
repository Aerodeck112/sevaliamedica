<?php

namespace App\Modules\Site\Services\Hub;

use App\Core\Settings\Settings;
use App\Modules\Cms\Models\Page;
use App\Modules\Site\Http\Controllers\PageController;

/**
 * Secțiuni dinamice care pot fi puse în orice pagină din CMS cu un bloc gol:
 *   <div data-sv-widget="harta-mures"></div> — harta interactivă a județului cu locațiile Sevalia;
 *   <div data-sv-widget="facebook"></div>    — postările paginii de Facebook (cu consimțământ);
 *   <div data-sv-widget="zona" data-location="band" data-specialty="medicina-de-familie" data-label="Medicină de familie"></div>
 *       — locația (adresă, telefon) și localitățile din județ pentru care ea este cea mai apropiată (geo-SEO, date reale);
 *   <div data-sv-widget="servicii" data-group="recuperare" data-limit="8"></div>
 *       — terapiile de recuperare publicate, fiecare cu descrierea scrisă de clinică pe pagina ei.
 * Blocul se înlocuiește la afișare; în editor rămâne un simplu marcaj (fără cod executabil în conținut).
 */
final class Widgets
{
    /** Paginile de terapii de recuperare (în ordinea afișării); apar doar cele publicate. */
    public const RECOVERY = [
        '/kinetoterapie', '/fizioterapie-targu-mures', '/reabilitare-medicala-mures', '/decompresie-vertebrala-robotizata',
        '/alterg-via-banda-antigravitationala-recuperare-medicala', '/hydro-physio-banda-de-alergat-subacvala-recuperare-rapida',
        '/recuperare-postoperatorie-cpmotion', '/electroterapie', '/tr-therapy', '/shockwave-focusat', '/super-inductive-system-sis',
        '/laserterapie', '/magnetoterapie', '/ultrasonoterapie', '/masaj', '/drenaj-limfatic', '/kinesio-taping', '/dry-needling',
        '/baie-stanger-electrohidroterapie', '/bai-galvanice', '/dus-subacval', '/termoterapie', '/salinoterapie',
    ];

    public static function expand(string $html, ?string $path = null): string
    {
        if (! str_contains($html, 'data-sv-widget=')) {
            return $html;
        }

        return (string) preg_replace_callback('~<div\b([^>]*)\bdata-sv-widget="(harta-mures|facebook|zona|servicii)"([^>]*)>\s*</div>~', function ($m) use ($path) {
            $attrs = self::attrs($m[1].' '.$m[3]);

            return match ($m[2]) {
                'harta-mures' => self::map(),
                'facebook' => self::facebook(),
                'zona' => self::zone($attrs),
                'servicii' => self::services($attrs, $path),
            };
        }, $html);
    }

    /** @return array<string, string> */
    private static function attrs(string $raw): array
    {
        preg_match_all('~\bdata-([a-z-]+)="([^"]*)"~', $raw, $m, PREG_SET_ORDER);
        $out = [];
        foreach ($m as [, $name, $value]) {
            $out[$name] = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        return $out;
    }

    private static function map(): string
    {
        $area = app(MuresArea::class);
        if ($area->network() === []) {
            return '';
        }

        return view('site::hub.map', [
            'mapUrl' => '/zona-mures/harta.json?v='.$area->mapVersion(),
            'highlight' => null,
            'network' => $area->network(),
            'attribution' => MuresArea::ATTRIBUTION,
        ])->render();
    }

    private static function facebook(): string
    {
        $links = array_merge(PageController::SOCIAL_DEFAULTS, (array) app(Settings::class)->get('site.social', []));
        $url = (string) ($links['facebook'] ?? '');
        if (! str_starts_with($url, 'https://www.facebook.com/')) {
            return '';
        }

        return view('site::partials.facebook', ['url' => $url])->render();
    }

    /** @param array<string, string> $a */
    private static function zone(array $a): string
    {
        $area = app(MuresArea::class);
        $location = collect($area->network())->firstWhere('slug', $a['location'] ?? '');
        if (! $location) {
            return '';
        }
        $uats = $area->zone($location['slug'], ($a['specialty'] ?? '') ?: null);
        if ($uats === []) {
            return '';
        }

        return view('site::hub.zone', [
            'location' => $location,
            'label' => trim($a['label'] ?? '') ?: 'Serviciile Sevalia',
            'uats' => $uats,
        ])->render();
    }

    /** „Electroterapie Târgu Mureș | SEVALIA” → „Electroterapie” (fără localitatea repetată la fiecare rând). */
    public static function serviceName(string $seoTitle, string $title): string
    {
        $name = $seoTitle !== '' ? $seoTitle : $title;
        $name = explode(' | ', $name)[0];
        $name = explode(' – ', $name)[0];
        $name = trim((string) preg_replace('/\s+/u', ' ', (string) preg_replace('/\bT[âa]rgu\s+Mure[șş]\b|,\s*$/u', ' ', $name)), ' ,');

        return mb_strtoupper(mb_substr($name, 0, 1)).mb_substr($name, 1);
    }

    /** @param array<string, string> $a */
    private static function services(array $a, ?string $path): string
    {
        $paths = array_values(array_filter(self::RECOVERY, fn ($p) => $p !== $path));
        $pages = Page::whereIn('path', $paths)->whereNotNull('published_version_id')->with('publishedVersion')->get()->keyBy('path');
        $items = [];
        foreach ($paths as $p) {
            $page = $pages->get($p);
            if (! $page || ! $page->publishedVersion || ! empty($page->publishedVersion->seo['noindex'])) {
                continue;
            }
            $items[] = [
                'url' => $p,
                'name' => self::serviceName((string) ($page->publishedVersion->seo['title'] ?? ''), (string) $page->title),
                // Textul vine din descrierea paginii (scrisă de clinică), nu este inventat.
                'text' => (string) ($page->publishedVersion->seo['description'] ?? ''),
            ];
        }
        $limit = max(0, (int) ($a['limit'] ?? 0));
        if ($limit > 0) {
            $items = array_slice($items, 0, $limit);
        }
        if ($items === []) {
            return '';
        }

        return view('site::hub.services', [
            'items' => $items,
            'heading' => trim($a['title'] ?? '') ?: 'Terapii de recuperare la Sevalia Târgu Mureș',
            'all' => $limit > 0,
        ])->render();
    }
}
