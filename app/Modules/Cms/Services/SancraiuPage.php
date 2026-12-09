<?php

namespace App\Modules\Cms\Services;

use App\Modules\Clinic\Models\Location;
use App\Modules\Cms\Models\Page;
use App\Modules\Site\Services\PageCache;
use Illuminate\Support\Str;

/**
 * Conținutul paginii Sevalia Sâncraiu de Mureș și programul locației, confirmate de clinică la 2026-12-07
 * (dr. Tovissi Gabriella — medic de familie, cabinet și teren; psiholog Godan Ioana).
 *
 * Clasă separată de SancraiuLaunch: migrarea care actualizează o instalare ce are deja pagina (0.9.11) rulează cu
 * codul vechi, unde SancraiuLaunch este încă versiunea veche; această clasă nu există acolo și se încarcă din
 * versiunea care se instalează. De aceea nu depinde de SancraiuLaunch.
 */
final class SancraiuPage
{
    public const PATH = '/medicina-de-familie-sancraiu-de-mures';

    public const ADDRESS = 'str. Principală nr. 98';

    /** Punctul exact (str. Principală nr. 98, la giratoriu, după OpenStreetMap): căutarea după adresă ducea în Nazna. */
    public const MAP_QUERY = '46.5510076, 24.526374';

    public const PHONE = '0759 023 105';

    public const PHONE_2 = '0365 403 001';

    public const EMAIL = 'giratoriu@sevalia.ro';

    /** Nota versiunii create automat în 0.9.11 (doar ea se înlocuiește; o pagină editată din CMS rămâne). */
    public const NOTE = 'Locația Sevalia Sâncraiu de Mureș (deschidere 2026-12-08)';

    public const NOTE_REFRESH = 'Sâncraiu de Mureș: programul și textele confirmate de clinică (2026-12-07)';

    /**
     * Pentru instalările care au primit deja pagina (0.9.11): textele și programul confirmate ulterior. Pagina se
     * actualizează doar dacă ultima ei versiune publicată este cea generată automat (o pagină editată din CMS nu se
     * suprascrie); programul locației se completează doar dacă lipsește.
     *
     * @return array{page: bool, location: bool, locations_page: bool}
     */
    public static function refresh(PageService $pages): array
    {
        $result = ['page' => false, 'location' => false, 'locations_page' => false];
        $page = Page::where('path', self::PATH)->with('publishedVersion')->first();
        if ($page && $page->publishedVersion && $page->publishedVersion->note === self::NOTE) {
            // Titlul și descrierea noi au prioritate față de cele generate automat în 0.9.11.
            $seo = array_merge((array) $page->publishedVersion->seo, self::seo());
            $new = $pages->saveVersion($page, self::blocks(), $seo, (array) $page->publishedVersion->settings, null, null, self::NOTE_REFRESH);
            $pages->publish($page->fresh(), $new, null);
            $result['page'] = true;
        }
        $location = Location::where('slug', 'sancraiu-de-mures')->first();
        if ($location && empty($location->opening_hours)) {
            $location->forceFill(['opening_hours' => self::OPENING_HOURS])->save();
            $result['location'] = true;
        }
        $list = Page::where('path', '/locatii')->with('publishedVersion')->first();
        $version = $list?->publishedVersion;
        $old = '<p><strong>Program:</strong> sunați pentru programări și informații.</p><p><a href="'.self::PATH.'">';
        if ($version) {
            $blocks = $version->blocks;
            foreach ($blocks as $i => $b) {
                if (str_contains((string) ($b['html'] ?? ''), $old)) {
                    $blocks[$i]['html'] = str_replace($old, '<p><strong>Program:</strong> luni – vineri, <a href="'.self::PATH.'#program">programul detaliat</a></p><p><a href="'.self::PATH.'">', $b['html']);
                    $result['locations_page'] = true;
                }
            }
            if ($result['locations_page']) {
                $new = $pages->saveVersion($list, $blocks, (array) $version->seo, (array) $version->settings, null, null, self::NOTE_REFRESH);
                $pages->publish($list->fresh(), $new, null);
            }
        }
        PageCache::flush();

        return $result;
    }

    public static function seo(): array
    {
        return [
            'title' => 'Medicină de familie și psihologie Sâncraiu de Mureș | Sevalia',
            'og_title' => 'Medicină de familie & Consiliere Psihologică în Sâncraiu de Mureș',
            'description' => 'Sevalia Sâncraiu de Mureș: medicină de familie (dr. Tovissi Gabriella) și consiliere psihologică, str. Principală nr. 98, la giratoriu.',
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
                .'<h1 style="text-align: left;"><strong>Medicină de familie &amp; Consiliere Psihologică în Sâncraiu de Mureș</strong></h1>'
                .'<p class="lead">Sevalia Medica și-a deschis porțile în Sâncraiu de Mureș: un cabinet de medicină de familie și psihologie, pe strada Principală nr. 98, la giratoriu.</p>'
                .'<p><a class="btn btn-secondary btn-lg me-2 mb-2" href="tel:'.preg_replace('/[^0-9+]/', '', self::PHONE).'">Sună: '.self::PHONE.'</a>'
                .'<a class="btn btn-outline-light btn-lg mb-2" href="/contactus">Trimite o solicitare</a></p></div></section>'),
            self::block('Despre', self::section(
                '<h2>Sevalia, acum și în Sâncraiu de Mureș</h2>'
                .'<p>După locațiile din Târgu Mureș (cartierele Unirii și Maurer) și cabinetul din Band, echipa Sevalia este acum aproape și de locuitorii din Sâncraiu de Mureș și Nazna. Am ales un loc ușor de găsit, la giratoriul din centrul comunei, ca drumul până la medic să fie cât mai simplu pentru întreaga familie.</p>'
                .'<p>Aici găsiți aceeași grijă cu care v-am obișnuit la Sevalia: timp pentru întrebări, explicații clare și îndrumare atunci când este nevoie de un specialist.</p>')),
            self::block('Servicii', '<section class="s_text_block pt24 pb24 o_colored_level"><div class="container"><div class="row">'
                .'<div class="col-lg-6 pb24 o_colored_level"><div class="h-100 p-4 rounded border">'
                .'<h2 class="h3"><i class="fa fa-stethoscope fa-fw me-2"></i>Medicină de familie</h2>'
                .'<p>La Sevalia Sâncraiu de Mureș, medicul de familie este primul medic la care puteți apela când apare o problemă de sănătate. Consultă atât copii, cât și adulți, evaluează afecțiunile acute și le monitorizează pe cele de durată. Când este nevoie, vă îndrumă către specialistul potrivit.</p>'
                .'<p>Pentru consultații de reumatologie, reabilitare medicală, medicină internă, pediatrie, cardiologie pediatrică, neurologie și psihiatrie, vă așteptăm în <a href="/locatii">locațiile Sevalia din Târgu Mureș</a>.</p>'
                .'<p class="small"><strong>Medic de familie:</strong> dr. Tovissi Gabriella</p>'
                .'</div></div>'
                .'<div class="col-lg-6 pb24 o_colored_level"><div class="h-100 p-4 rounded border">'
                .'<h2 class="h3"><i class="fa fa-comments fa-fw me-2"></i>Consiliere psihologică</h2>'
                .'<p>Uneori, sănătatea înseamnă și cineva care să vă asculte. În cabinetul de psihologie din Sâncraiu de Mureș puteți discuta, într-un cadru discret și confidențial, despre stres, anxietate, dificultăți emoționale sau schimbări prin care treceți.</p>'
                .'<p>Dacă este nevoie și de o evaluare medicală, medicul de familie vă poate îndruma către specialistul potrivit.</p>'
                .'<p class="small"><strong>Psiholog:</strong> Godan Ioana</p>'
                .'</div></div></div></div></section>'),
            self::block('Program', self::scheduleHtml()),
            self::block('Unde ne găsiți', '<section class="s_text_block pt24 pb48 o_colored_level"><div class="container"><div class="row">'
                .'<div class="col-lg-5 pb24 o_colored_level">'
                .'<h2>Unde ne găsiți</h2>'
                .'<p><i class="fa fa-map-marker fa-fw me-2"></i><strong>Sevalia Medica Sâncraiu de Mureș</strong><br>'.self::ADDRESS.', Sâncraiu de Mureș, jud. Mureș — la giratoriu</p>'
                .'<p><i class="fa fa-phone fa-fw me-2"></i>'.$tel(self::PHONE).'<br><i class="fa fa-phone fa-fw me-2"></i>'.$tel(self::PHONE_2).'</p>'
                .'<p><i class="fa fa-envelope fa-fw me-2"></i><a href="mailto:'.self::EMAIL.'">'.self::EMAIL.'</a></p>'
                .'<p><strong>Program:</strong> luni – vineri, <a href="#program">vezi programul detaliat</a>.</p>'
                .'<p><a data-location="sancraiu-de-mures" href="https://maps.google.com/maps?q='.rawurlencode(self::MAP_QUERY).'" target="_blank" rel="noopener">Deschide în Google Maps</a> · <a href="/locatii">Toate locațiile Sevalia</a></p>'
                .'</div>'
                .'<div class="col-lg-7 pb24 o_colored_level"><section class="s_map" data-map-address="'.self::MAP_QUERY.'" data-map-zoom="16" style="min-height: 320px;">'
                .'<div class="map_container o_not_editable" style="height: 320px;"><iframe class="s_map_embedded o_not_editable" data-location="sancraiu-de-mures" src="'.$map.'" width="100%" height="320" frameborder="0" scrolling="no" aria-label="Hartă" loading="lazy" title="Hartă – Sevalia Sâncraiu de Mureș"></iframe></div>'
                .'</section></div></div></div></section>'),
            self::block('Întrebări frecvente', self::section(
                '<h2>Întrebări frecvente</h2>'
                .'<h3>Unde se află cabinetul Sevalia din Sâncraiu de Mureș?</h3>'
                .'<p>Pe strada Principală nr. 98, la giratoriul din Sâncraiu de Mureș, județul Mureș.</p>'
                .'<h3>Cum fac o programare?</h3>'
                .'<p>Sunați la '.$tel(self::PHONE).' sau la '.$tel(self::PHONE_2).', scrieți-ne la <a href="mailto:'.self::EMAIL.'">'.self::EMAIL.'</a> ori trimiteți o solicitare din <a href="/contactus">formularul de contact</a>; vă contactăm noi pentru stabilirea programării.</p>'
                .'<h3>Care este programul cabinetului?</h3>'
                .'<p>Luni – vineri. Medicul de familie și psihologul au programe diferite în fiecare zi; le găsiți în <a href="#program">programul de funcționare</a> de mai sus.</p>'
                .'<h3>Ce specialități sunt disponibile în Sâncraiu de Mureș?</h3>'
                .'<p>Medicină de familie și consiliere psihologică. Pentru alte specialități vă așteptăm în locațiile Sevalia din Târgu Mureș.</p>'
                .'<h3>Pot veni și cu copilul?</h3>'
                .'<p>Da. Medicina de familie se adresează întregii familii, copii și adulți.</p>')),
            self::block('Programare', '<section class="s_call_to_action pt64 pb48 o_colored_level o_cc o_cc5" data-snippet="s_call_to_action"><div class="container"><div class="row">'
                .'<div class="col-lg-8 pb16 o_colored_level"><h3>Vă așteptăm la Sevalia Sâncraiu de Mureș, la giratoriu.</h3><p>Programări: '.$tel(self::PHONE).' · '.$tel(self::PHONE_2).'</p></div>'
                .'<div class="col-lg-4 pt8 o_colored_level"><p style="text-align: right;"><a class="mb-2 btn btn-secondary btn-lg" href="/contactus">Trimite o solicitare</a></p></div>'
                .'</div></div></section>'),
        ];
    }

    /** Programul confirmat de clinică (2026-12-07): medicul de familie (cabinet și teren) și psihologul. */
    public const SCHEDULE = [
        'doctor' => ['name' => 'Dr. Tovissi Gabriella', 'role' => 'medic de familie', 'days' => [
            'Luni' => ['08:30 – 13:30', '13:30 – 14:30'], 'Marți' => ['15:00 – 21:00', '14:00 – 15:00'], 'Miercuri' => ['08:30 – 14:30', '07:30 – 08:30'],
            'Joi' => ['13:00 – 20:00', '12:00 – 13:00'], 'Vineri' => ['08:30 – 14:30', '07:30 – 08:30']]],
        'psychologist' => ['name' => 'Godan Ioana', 'role' => 'psiholog', 'days' => [
            'Luni' => '14:00 – 21:00', 'Marți' => '08:30 – 14:30', 'Miercuri' => '15:00 – 21:00', 'Joi' => '08:30 – 12:30', 'Vineri' => '15:00 – 19:00']],
    ];

    /** Programul locației (cabinet + psiholog), pentru Clinică → Locații și datele structurate. Zilele ISO: 1 = luni. */
    public const OPENING_HOURS = [
        1 => [['08:30', '13:30'], ['14:00', '21:00']],
        2 => [['08:30', '14:30'], ['15:00', '21:00']],
        3 => [['08:30', '14:30'], ['15:00', '21:00']],
        4 => [['08:30', '12:30'], ['13:00', '20:00']],
        5 => [['08:30', '14:30'], ['15:00', '19:00']],
    ];

    private static function scheduleHtml(): string
    {
        $d = self::SCHEDULE['doctor'];
        $p = self::SCHEDULE['psychologist'];
        $rows = '';
        foreach ($d['days'] as $day => [$cabinet, $field]) {
            $rows .= '<tr><th scope="row">'.$day.'</th><td>'.$cabinet.'</td><td>'.$field.'</td></tr>';
        }
        $psy = '';
        foreach ($p['days'] as $day => $hours) {
            $psy .= '<tr><th scope="row">'.$day.'</th><td>'.$hours.'</td></tr>';
        }

        return '<section class="s_text_block pt48 pb24 o_colored_level" id="program"><div class="container">'
            .'<h2>Program de funcționare</h2>'
            .'<div class="row">'
            .'<div class="col-lg-7 pb24 o_colored_level"><div class="h-100 p-4 rounded border">'
            .'<h3 class="h4"><i class="fa fa-stethoscope fa-fw me-2"></i>'.$d['name'].' — '.$d['role'].'</h3>'
            .'<table class="table sv-schedule"><thead><tr><th scope="col">Ziua</th><th scope="col">Cabinet</th><th scope="col">Teren</th></tr></thead><tbody>'.$rows.'</tbody></table>'
            .'</div></div>'
            .'<div class="col-lg-5 pb24 o_colored_level"><div class="h-100 p-4 rounded border">'
            .'<h3 class="h4"><i class="fa fa-comments fa-fw me-2"></i>'.$p['name'].' — '.$p['role'].'</h3>'
            .'<table class="table sv-schedule"><thead><tr><th scope="col">Ziua</th><th scope="col">Program</th></tr></thead><tbody>'.$psy.'</tbody></table>'
            .'</div></div>'
            .'</div><p class="small">Sâmbătă și duminică: închis. Pentru programări sunați la '
            .'<a href="tel:'.preg_replace('/[^0-9+]/', '', self::PHONE).'">'.self::PHONE.'</a>.</p></div></section>';
    }

    private static function block(string $label, string $html): array
    {
        return ['uid' => Str::lower(Str::random(11)), 'type' => 'html', 'label' => $label, 'snippet' => null, 'hidden' => false, 'html' => $html];
    }

    private static function section(string $inner): string
    {
        return '<section class="s_text_block pt48 pb24 o_colored_level" data-snippet="s_text_block"><div class="s_allow_columns container">'.$inner.'</div></section>';
    }
}
