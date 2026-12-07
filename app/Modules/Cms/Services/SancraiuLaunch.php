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
 * 0365 403 001, giratoriu@sevalia.ro, specialități: medicină de familie și psihologie. Programul de funcționare nu
 * este încă stabilit: pagina trimite la telefon. Nu se adaugă medici, tarife sau contracte nedeclarate.
 *
 * Idempotent: ce există deja (locație, pagină, coloană în meniu, anunț) nu se suprascrie, deci modificările făcute
 * ulterior din panou se păstrează.
 */
final class SancraiuLaunch
{
    public const PATH = '/medicina-de-familie-sancraiu-de-mures';

    public const ADDRESS = 'str. Principală nr. 98';

    public const MAP_QUERY = 'Strada Principală 98, Sâncraiu de Mureș';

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
            'phone' => self::PHONE, 'email' => self::EMAIL, 'map_query' => self::MAP_QUERY,
            'is_active' => true, 'sort' => (int) Location::max('sort') + 1,
        ]);

        return true;
    }

    public static function seo(): array
    {
        return [
            'title' => 'Medicină de familie Sâncraiu de Mureș | Sevalia Medica',
            'og_title' => 'Sevalia Sâncraiu de Mureș – medicină de familie și psihologie',
            'description' => 'Sevalia Medica Sâncraiu de Mureș: medicină de familie și psihologie, pe str. Principală nr. 98, la giratoriu. Programări la 0759 023 105.',
            'keywords' => 'medic de familie Sâncraiu de Mureș, medicină de familie Sâncraiu de Mureș, psiholog Sâncraiu de Mureș, cabinet medical Sâncraiu de Mureș, Sevalia Sâncraiu',
            'noindex' => false,
        ];
    }

    /** @return list<array> */
    public static function blocks(): array
    {
        $tel = fn (string $p) => '<a href="tel:'.preg_replace('/[^0-9+]/', '', $p).'">'.$p.'</a>';
        $map = 'https://maps.google.com/maps?q='.rawurlencode(self::MAP_QUERY).'&amp;t=m&amp;z=16&amp;ie=UTF8&amp;iwloc=&amp;output=embed';

        return [
            self::block('Titlu', '<section class="s_title pt48 pb48 o_colored_level o_cc o_cc5" data-snippet="s_title"><div class="s_allow_columns container">'
                .'<p><span class="sv-new-badge">Locație nouă</span></p>'
                .'<h1 style="text-align: left;"><strong>Medicină de familie în Sâncraiu de Mureș</strong></h1>'
                .'<p class="lead">Sevalia Medica și-a deschis porțile în Sâncraiu de Mureș: un cabinet de medicină de familie și psihologie, chiar la giratoriu, pe strada Principală nr. 98.</p>'
                .'<p><a class="btn btn-secondary btn-lg me-2 mb-2" href="tel:'.preg_replace('/[^0-9+]/', '', self::PHONE).'">Sună: '.self::PHONE.'</a>'
                .'<a class="btn btn-outline-light btn-lg mb-2" href="/contactus">Trimite o solicitare</a></p></div></section>'),
            self::block('Despre', self::section(
                '<h2>Sevalia, acum și în Sâncraiu de Mureș</h2>'
                .'<p>După locațiile din Târgu Mureș (cartierele Unirii și Maurer) și cabinetul din Band, echipa Sevalia este acum aproape și de locuitorii din Sâncraiu de Mureș și din satul Nazna. Am ales un loc ușor de găsit, la giratoriul din centrul comunei, ca drumul până la medic să fie cât mai simplu pentru întreaga familie.</p>'
                .'<p>Aici găsiți aceeași grijă pentru pacient pe care o știți de la Sevalia: timp pentru întrebări, explicații clare și îndrumare atunci când este nevoie de un specialist.</p>')),
            self::block('Servicii', '<section class="s_text_block pt24 pb24 o_colored_level"><div class="container"><div class="row">'
                .'<div class="col-lg-6 pb24 o_colored_level"><div class="h-100 p-4 rounded border">'
                .'<h2 class="h3"><i class="fa fa-stethoscope fa-fw me-2"></i>Medicină de familie</h2>'
                .'<p>Medicul de familie este primul medic la care apelați pentru o problemă de sănătate: pentru copii și adulți, pentru afecțiuni acute sau pentru urmărirea celor de durată. Tot el vă îndrumă, atunci când este cazul, către medicul specialist potrivit.</p>'
                .'<p>Pentru consultații de specialitate — reumatologie, reabilitare medicală, medicină internă, pediatrie, neurologie sau psihiatrie — vă așteptăm și în <a href="/locatii">locațiile Sevalia din Târgu Mureș</a>.</p>'
                .'</div></div>'
                .'<div class="col-lg-6 pb24 o_colored_level"><div class="h-100 p-4 rounded border">'
                .'<h2 class="h3"><i class="fa fa-comments fa-fw me-2"></i>Psihologie</h2>'
                .'<p>Uneori, sănătatea înseamnă și cineva care să vă asculte. În cabinetul de psihologie din Sâncraiu de Mureș puteți discuta, într-un cadru discret și confidențial, despre stres, anxietate, dificultăți emoționale sau schimbări prin care treceți.</p>'
                .'<p>Dacă este nevoie și de o evaluare medicală, medicul de familie vă poate îndruma către specialistul potrivit.</p>'
                .'</div></div></div></div></section>'),
            self::block('Unde ne găsiți', '<section class="s_text_block pt24 pb48 o_colored_level"><div class="container"><div class="row">'
                .'<div class="col-lg-5 pb24 o_colored_level">'
                .'<h2>Unde ne găsiți</h2>'
                .'<p><i class="fa fa-map-marker fa-fw me-2"></i><strong>Sevalia Medica Sâncraiu de Mureș</strong><br>'.self::ADDRESS.', Sâncraiu de Mureș, jud. Mureș — la giratoriu</p>'
                .'<p><i class="fa fa-phone fa-fw me-2"></i>'.$tel(self::PHONE).'<br><i class="fa fa-phone fa-fw me-2"></i>'.$tel(self::PHONE_2).'</p>'
                .'<p><i class="fa fa-envelope fa-fw me-2"></i><a href="mailto:'.self::EMAIL.'">'.self::EMAIL.'</a></p>'
                .'<p><strong>Program:</strong> sunați-ne pentru programări și pentru programul de funcționare.</p>'
                .'<p><a href="https://maps.google.com/maps?q='.rawurlencode(self::MAP_QUERY).'" target="_blank" rel="noopener">Deschide în Google Maps</a> · <a href="/locatii">Toate locațiile Sevalia</a></p>'
                .'</div>'
                .'<div class="col-lg-7 pb24 o_colored_level"><section class="s_map" data-map-address="'.self::MAP_QUERY.'" data-map-zoom="16" style="min-height: 320px;">'
                .'<div class="map_container o_not_editable" style="height: 320px;"><iframe class="s_map_embedded o_not_editable" src="'.$map.'" width="100%" height="320" frameborder="0" scrolling="no" aria-label="Hartă" loading="lazy" title="Hartă – Sevalia Sâncraiu de Mureș"></iframe></div>'
                .'</section></div></div></div></section>'),
            self::block('Întrebări frecvente', self::section(
                '<h2>Întrebări frecvente</h2>'
                .'<h3>Unde se află cabinetul Sevalia din Sâncraiu de Mureș?</h3>'
                .'<p>Pe strada Principală nr. 98, la giratoriul din Sâncraiu de Mureș, județul Mureș.</p>'
                .'<h3>Cum fac o programare?</h3>'
                .'<p>Sunați la '.$tel(self::PHONE).' sau la '.$tel(self::PHONE_2).', scrieți-ne la <a href="mailto:'.self::EMAIL.'">'.self::EMAIL.'</a> ori trimiteți o solicitare din <a href="/contactus">formularul de contact</a>; vă contactăm noi pentru stabilirea programării.</p>'
                .'<h3>Ce specialități sunt disponibile în Sâncraiu de Mureș?</h3>'
                .'<p>Medicină de familie și psihologie. Pentru alte specialități vă așteptăm în locațiile Sevalia din Târgu Mureș.</p>'
                .'<h3>Pot veni și cu copilul?</h3>'
                .'<p>Da. Medicina de familie se adresează întregii familii, copii și adulți.</p>')),
            self::block('Programare', '<section class="s_call_to_action pt64 pb48 o_colored_level o_cc o_cc5" data-snippet="s_call_to_action"><div class="container"><div class="row">'
                .'<div class="col-lg-8 pb16 o_colored_level"><h3>Vă așteptăm la Sevalia Sâncraiu de Mureș, la giratoriu.</h3><p>Programări: '.$tel(self::PHONE).' · '.$tel(self::PHONE_2).'</p></div>'
                .'<div class="col-lg-4 pt8 o_colored_level"><p style="text-align: right;"><a class="mb-2 btn btn-secondary btn-lg" href="/contactus">Trimite o solicitare</a></p></div>'
                .'</div></div></section>'),
        ];
    }

    private static function block(string $label, string $html): array
    {
        return ['uid' => Str::lower(Str::random(11)), 'type' => 'html', 'label' => $label, 'snippet' => null, 'hidden' => false, 'html' => $html];
    }

    private static function section(string $inner): string
    {
        return '<section class="s_text_block pt48 pb24 o_colored_level" data-snippet="s_text_block"><div class="s_allow_columns container">'.$inner.'</div></section>';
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
                    .'<p><strong>Program:</strong> sunați pentru programări și informații.</p>'
                    .'<p><a href="'.self::PATH.'">Despre Sevalia Sâncraiu de Mureș</a> · <a href="https://maps.google.com/maps?q='.rawurlencode(self::MAP_QUERY).'" target="_blank" rel="noopener">Deschide în Google Maps</a></p>'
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
