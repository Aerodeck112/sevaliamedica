<?php

namespace App\Modules\Cms\Services;

use App\Modules\Clinic\Models\Location;
use App\Modules\Clinic\Models\Specialty;
use App\Modules\Cms\Models\MenuItem;
use App\Modules\Cms\Models\Page;
use App\Modules\Site\Services\Announcement;
use App\Modules\Site\Services\PageCache;
use Illuminate\Support\Str;

/**
 * Deschiderea locației Sevalia Sâncraiu de Mureș (cerută de clinică la 2026-12-07; deschidere 2026-12-08):
 * locația în Clinică → Locații, specialitățile „Medicină de familie” și „Psihologie”, pagina dedicată, cardul de pe
 * /locatii, coloana din meniul „Locații” și anunțul de pe site.
 *
 * Date confirmate de clinică: str. Principală nr. 98, Sâncraiu de Mureș (la giratoriu), tel. 0759 023 105 și
 * 0365 403 001, giratoriu@sevalia.ro, specialități: medicină de familie și psihologie. Conținutul paginii și programul
 * sunt în SancraiuPage. Nu se adaugă tarife sau contracte nedeclarate.
 *
 * Idempotent: ce există deja (locație, pagină, coloană în meniu, anunț) nu se suprascrie, deci modificările făcute
 * ulterior din panou se păstrează.
 */
final class SancraiuLaunch
{
    public const PATH = '/medicina-de-familie-sancraiu-de-mures';

    public const ADDRESS = 'str. Principală nr. 98';

    /** Punctul exact (str. Principală nr. 98, la giratoriu, după OpenStreetMap): căutarea după adresă ducea în Nazna. */
    public const MAP_QUERY = '46.5510076, 24.526374';

    public const PHONE = '0759 023 105';

    public const PHONE_2 = '0365 403 001';

    public const EMAIL = 'giratoriu@sevalia.ro';

    public const NOTE = 'Locația Sevalia Sâncraiu de Mureș (deschidere 2026-12-08)';

    /** @return array{location: bool, page: bool, locations_page: bool, menu: bool, announcement: bool} */
    public static function run(PageService $pages): array
    {
        $result = ['location' => self::ensureLocation(), 'page' => false, 'locations_page' => false, 'menu' => false, 'announcement' => false];

        if (! Page::where('path', self::PATH)->exists()) {
            $page = Page::create(['path' => self::PATH, 'title' => 'Medicină de familie Sâncraiu de Mureș', 'kind' => Page::KIND_PAGE]);
            $version = $pages->saveVersion($page, self::blocks(), self::seo(), [], null, null, self::NOTE);
            $pages->publish($page->fresh(), $version, null);
            $result['page'] = true;
        }
        $result['locations_page'] = self::updateLocationsPage($pages);
        $result['menu'] = self::updateMenu();
        $result['announcement'] = self::ensureAnnouncement();
        PageCache::flush();

        return $result;
    }

    private static function ensureLocation(): bool
    {
        foreach (['Medicină de familie' => 'medicina-de-familie', 'Psihologie' => 'psihologie'] as $name => $slug) {
            Specialty::firstOrCreate(['slug' => $slug], ['name' => $name, 'is_active' => true, 'sort' => (int) Specialty::max('sort') + 1]);
        }
        if (Location::where('slug', 'sancraiu-de-mures')->exists()) {
            return false;
        }
        Location::create([
            'name' => 'Locație SÂNCRAIU DE MUREȘ – medicină de familie', 'slug' => 'sancraiu-de-mures',
            'address' => self::ADDRESS.' (la giratoriu)', 'city' => 'Sâncraiu de Mureș', 'county' => 'Mureș',
            'phone' => self::PHONE, 'email' => self::EMAIL, 'map_query' => self::MAP_QUERY, 'opening_hours' => SancraiuPage::OPENING_HOURS,
            'is_active' => true, 'sort' => (int) Location::max('sort') + 1,
        ]);

        return true;
    }

    public static function seo(): array
    {
        return SancraiuPage::seo();
    }

    /** @return list<array> */
    public static function blocks(): array
    {
        return SancraiuPage::blocks();
    }

    /** Cardul de pe /locatii (pagina creată la auditul din 2026-11) și titlul ei. */
    private static function updateLocationsPage(PageService $pages): bool
    {
        $page = Page::where('path', '/locatii')->with('publishedVersion')->first();
        $version = $page?->publishedVersion;
        if (! $version) {
            return false;
        }
        $blocks = $version->blocks;
        $changed = false;
        foreach ($blocks as $i => $b) {
            $html = (string) ($b['html'] ?? '');
            if (str_contains($html, 'id="band"') && ! str_contains($html, 'id="sancraiu"')) {
                $card = '<div class="col-lg-6 pb24 o_colored_level" id="sancraiu"><div class="h-100 p-4 rounded border">'
                    .'<h2 class="h4"><i class="fa fa-map-marker me-2"></i>Sâncraiu de Mureș <span class="sv-new-badge">nou</span></h2>'
                    .'<p>'.self::ADDRESS.', Sâncraiu de Mureș — la giratoriu<br><i class="fa fa-phone fa-fw me-1"></i><a href="tel:'.preg_replace('/[^0-9+]/', '', self::PHONE).'">'.self::PHONE.'</a> · '
                    .'<a href="tel:'.preg_replace('/[^0-9+]/', '', self::PHONE_2).'">'.self::PHONE_2.'</a></p>'
                    .'<p><strong>Specialități:</strong> Medicină de familie, psihologie</p>'
                    .'<p><strong>Program:</strong> luni – vineri, <a href="'.self::PATH.'#program">programul detaliat</a></p>'
                    .'<p><a href="'.self::PATH.'">Despre Sevalia Sâncraiu de Mureș</a> · <a data-location="sancraiu-de-mures" href="https://maps.google.com/maps?q='.rawurlencode(self::MAP_QUERY).'" target="_blank" rel="noopener">Deschide în Google Maps</a></p>'
                    .'</div></div>';
                // Patru locații: două pe rând.
                $html = str_replace('class="col-lg-4 pb24 o_colored_level"', 'class="col-lg-6 pb24 o_colored_level"', $html);
                $html = preg_replace('~(<div class="col-lg-6 pb24 o_colored_level" id="band">.*?</div></div>)~su', '$1'.$card, $html, 1) ?? $html;
                $blocks[$i]['html'] = $html;
                $changed = true;
            }
        }
        if (! $changed) {
            return false;
        }
        $seo = (array) $version->seo;
        $seo['title'] = $seo['og_title'] = 'Locațiile Sevalia – Târgu Mureș, Sâncraiu de Mureș și Band';
        $seo['description'] = 'Sevalia: două locații în Târgu Mureș (Unirii și Maurer), plus cabinete de medicină de familie în Sâncraiu de Mureș și Band.';
        $new = $pages->saveVersion($page, $blocks, $seo, (array) $version->settings, null, null, self::NOTE);
        $pages->publish($page->fresh(), $new, null);

        return true;
    }

    private static function updateMenu(): bool
    {
        $item = MenuItem::where('menu', 'header')->whereNull('parent_id')->where('label', 'Locații')->first();
        $mega = (array) ($item?->mega_block ?? []);
        $html = (string) ($mega['html'] ?? '');
        if ($html === '' || str_contains($html, self::PATH)) {
            return false;
        }
        $col = '<div class="col-12 col-sm py-2 d-flex align-items-center o_colored_level"><nav class="nav flex-column">'
            .'<a href="'.self::PATH.'" class="nav-link px-2 rounded text-wrap"><i class="fa fa-map-marker s_mega_menu_little_icons_icon fa-fw me-2"></i> <b style="display: inline-block;">Sâncraiu de Mureș</b> <span class="sv-new-badge">nou</span>'
            .'<br><span class="small text-muted ms-4">Medicină de familie, psihologie</span></a></nav></div>';
        $pos = strpos($html, '<div class="p-4 s_mega_menu_gray_area');
        $mega['html'] = $pos !== false ? substr($html, 0, $pos).$col.substr($html, $pos) : $html;
        $item->forceFill(['mega_block' => $mega])->save();

        return true;
    }

    private static function ensureAnnouncement(): bool
    {
        $service = app(Announcement::class);
        if ($service->config()['title'] !== '') {
            return false;
        }
        $service->save([
            'active' => true,
            'title' => 'Am deschis în Sâncraiu de Mureș!',
            'text' => 'Sevalia Medica vă așteaptă și în Sâncraiu de Mureș, pe str. Principală nr. 98, la giratoriu: medicină de familie și psihologie. Programări: '.self::PHONE.'.',
            'link' => self::PATH,
            'button' => 'Vezi noua locație',
            'until' => '2027-02-28',
        ]);

        return true;
    }
}
