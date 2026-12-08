<?php

namespace App\Modules\Cms\Services;

use App\Modules\Cms\Models\Page;
use App\Modules\Site\Services\PageCache;

/**
 * Scor SEO 100 și geo-SEO pe paginile de servicii (cerut de clinică la 2026-12-08, după verificarea în Google a
 * căutărilor „recuperare medicală tg mureș” și „kinetoterapie tg mureș”):
 *  - titluri și descrieri pentru Google în limitele recomandate (30–65 / 70–160 de caractere), scurtate din textele
 *    existente ale paginilor; se schimbă doar dacă valoarea actuală este încă în afara limitelor;
 *  - pagina de confirmare după formular exclusă din Google; paginile de contact, locații, tarife și ghid marcate
 *    „informative” (fără cerința de text minim a paginilor de serviciu);
 *  - H1 cu localitatea pe pagina „Recuperare medicală” (cuvântul cheie principal al clinicii);
 *  - pe paginile de servicii: secțiunea „aproape de dumneavoastră” (locația și localitățile din județ pentru care
 *    ea este cea mai apropiată, din datele hub-ului) și, pe paginile de recuperare, lista terapiilor de recuperare,
 *    fiecare cu descrierea scrisă de clinică pe pagina ei.
 *
 * Textele existente ale paginilor nu se modifică (în afară de H1-ul de mai sus, notat în OBSERVATII-CONTINUT);
 * se adaugă doar secțiuni. Idempotent; o pagină cu ciornă nepublicată nu se atinge.
 * Clasă nouă, încărcată din versiunea care se instalează (migrarea rulează cu codul vechi).
 */
final class SeoLaunch
{
    public const NOTE = 'SEO 100 și geo-SEO pe paginile de servicii';

    public const TITLES = [
        '/blog/blog-sevalia-1' => 'Blog Sevalia – articole despre sănătate și recuperare',
        '/blog/blog-sevalia-1/cum-poate-ajuta-decompresia-vertebrala-in-afectiunile-coloanei-lombare-8' => 'Decompresia vertebrală în afecțiunile coloanei lombare | Sevalia',
        '/blog/blog-sevalia-1/deficitul-de-vitamina-d-1' => 'Deficitul de vitamina D – prețul îndepărtării de natură | Sevalia',
        '/blog/blog-sevalia-1/incontinenta-urinara-7' => 'Incontinența urinară – când recuperarea devine posibilă',
        '/blog/blog-sevalia-1/insomnie-cauze-simptome-si-tratamente-eficiente-ce-spun-specialistii-14' => 'Insomnie: cauze, simptome și tratamente | Blog Sevalia',
        '/blog/blog-sevalia-1/scolioza-ce-este-cum-se-manifesta-si-ce-optiuni-de-tratament-exista-4' => 'Scolioza: ce este, cum se manifestă și opțiuni de tratament',
        '/blog/blog-sevalia-1/temperaturile-ridicate-edemele-si-drenajul-limfatic-abordare-medicala-si-terapeutica-13' => 'Temperaturile ridicate, edemele și drenajul limfatic | Sevalia',
        '/sevalia-cabinet-maurer-mures' => 'Sevalia Maurer – pediatrie, neurologie, psihiatrie, Târgu Mureș',
        '/termeni-si-conditii' => 'Termeni și condiții – Sevalia Târgu Mureș',
    ];

    public const DESCRIPTIONS = [
        '/' => 'Clinică de reumatologie și recuperare medicală în Târgu Mureș: consult de specialitate, kinetoterapie, electroterapie, hidroterapie, decompresie vertebrală.',
        '/alterg-via-banda-antigravitationala-recuperare-medicala' => 'Banda antigravitațională AlterG VIA ușurează pacientul la mers sau alergare prin presiune diferențială a aerului (DAP). La Sevalia Târgu Mureș.',
        '/am-dureri' => 'Expertiză în reumatologie și recuperare medicală la Sevalia Târgu Mureș: tratamente și planuri de reabilitare adaptate nevoilor fiecărui pacient.',
        '/baie-stanger-electrohidroterapie' => 'Baia Stanger combină curenții galvanici cu mineralele dizolvate în apă caldă: efect antiinflamator, analgezic și decontracturant. Sevalia Târgu Mureș.',
        '/blog/blog-sevalia-1' => 'Articolele Sevalia despre reumatologie, recuperare medicală, medicină internă și neurologie: afecțiuni, simptome și opțiuni de tratament.',
        '/blog/blog-sevalia-1/ce-face-de-fapt-medicul-internist-5' => 'Ce face un medic internist și de ce este numit „arhitectul sănătății tale”: cum vă ajută un consult de medicină internă pe termen lung.',
        '/blog/blog-sevalia-1/cum-poate-ajuta-decompresia-vertebrala-in-afectiunile-coloanei-lombare-8' => 'Decompresia vertebrală în tratamentul herniei de disc lombare: cum ajută la reducerea durerii și la restabilirea mobilității.',
        '/blog/blog-sevalia-1/incontinenta-urinara-7' => 'Incontinența urinară și disfuncția sexuală sunt adesea subiecte tabu. Tratamentul se adaptează tipului clinic, severității simptomelor și cauzei.',
        '/blog/blog-sevalia-1/meteorosensibilitatea-in-afectiunile-degenerative-9' => 'Sau de ce ne dor oasele când se schimbă vremea? Despre meteorosensibilitate în afecțiunile degenerative.',
        '/blog/blog-sevalia-1/platfus-picior-plat-cauze-simptome-si-tratament-eficient-6' => 'Ce este platfusul (piciorul plat), care sunt cauzele și simptomele frecvente și ce tratamente există, de la exerciții simple la soluții medicale.',
        '/blog/blog-sevalia-1/redoarea-matinala-ce-ne-transmite-corpul-nostru-10' => 'Redoarea matinală este senzația de „înțepenire” sau disconfort la primele mișcări după trezire. Ce înseamnă și ce ne transmite corpul nostru.',
        '/blog/blog-sevalia-1/scolioza-ce-este-cum-se-manifesta-si-ce-optiuni-de-tratament-exista-4' => 'Scolioza explicată: cauze, simptome, metode de diagnostic și opțiuni de tratament pentru această afecțiune a coloanei vertebrale.',
        '/dry-needling' => 'Dry needling la Sevalia Târgu Mureș: inactivarea punctelor de declanșare miofasciale, zone tensionate ale mușchilor din cauza stresului sau a posturii.',
        '/neurologie' => 'Consultații de neurologie la Sevalia Maurer, Târgu Mureș: dureri de cap frecvente, amețeli, tulburări de echilibru, amorțeli, probleme de memorie.',
        '/recuperare-postoperatorie-cpmotion' => 'Mobilizare pasivă a șoldului, genunchiului și gleznei cu aparatul CPMotion, pentru recuperarea postoperatorie sau posttraumatică. Sevalia Târgu Mureș.',
        '/reumatologie' => 'Diagnostic și tratament pentru afecțiunile musculo-scheletale și autoimune: consult la medicul reumatolog Sevalia din Târgu Mureș, cartierul Unirii.',
    ];

    /** Pagini informative: textul minim al paginilor de serviciu nu li se aplică. */
    public const INFO = ['/contactus', '/locatii', '/tarife-asistenta-medicala-ambulatorie-clinica', '/ghid-intrebari-medicina-interna', '/emsella-landing-oferta-vara'];

    /** Pagini care nu trebuie să apară în Google. */
    public const NOINDEX = ['/contactus-thank-you'];

    /** path => [H1 vechi (text), H1 nou] */
    public const H1 = ['/recuperare-medicala-mures' => ['Recuperare Medicală SEVALIA', 'Recuperare medicală în Târgu Mureș']];

    /** path => [locație, specialitate, eticheta serviciului, lista terapiilor de recuperare (0 = toate, null = fără)] */
    public const GEO = [
        '/recuperare-medicala-mures' => ['cartier-unirii', 'reabilitare-medicala', 'Recuperare medicală', 0],
        '/kinetoterapie' => ['cartier-unirii', 'reabilitare-medicala', 'Kinetoterapie', 8],
        '/fizioterapie-targu-mures' => ['cartier-unirii', 'reabilitare-medicala', 'Fizioterapie', 8],
        '/reabilitare-medicala-mures' => ['cartier-unirii', 'reabilitare-medicala', 'Reabilitare medicală', 8],
        '/dry-needling' => ['cartier-unirii', 'reabilitare-medicala', 'Dry needling', 8],
        '/servicii' => ['cartier-unirii', 'reabilitare-medicala', 'Recuperare și fizioterapie', null],
        '/reumatologie' => ['cartier-unirii', 'reumatologie', 'Reumatologie', null],
        '/medicina-interna-consultatii-tirgu-mures' => ['cartier-unirii', 'medicina-interna', 'Medicină internă', null],
        '/neurologie' => ['cartier-maurer', 'neurologie', 'Neurologie', null],
        '/pediatrie' => ['cartier-maurer', 'pediatrie', 'Pediatrie', null],
        '/psihiatrie' => ['cartier-maurer', 'psihiatrie', 'Psihiatrie', null],
        '/sevalia-cabinet-maurer-mures' => ['cartier-maurer', 'pediatrie', 'Pediatrie, neurologie și psihiatrie', null],
        '/medicina-de-familie-band-mures' => ['band', 'medicina-de-familie', 'Medicină de familie', null],
        '/medicina-de-familie-sancraiu-de-mures' => ['sancraiu-de-mures', 'medicina-de-familie', 'Medicină de familie', null],
    ];

    /** @return array{pages: list<string>, skipped: list<string>} */
    public static function run(PageService $pages): array
    {
        $paths = array_unique(array_merge(array_keys(self::TITLES), array_keys(self::DESCRIPTIONS), self::INFO, self::NOINDEX, array_keys(self::H1), array_keys(self::GEO)));
        $changed = [];
        $skipped = [];
        foreach (Page::whereIn('path', $paths)->whereNotNull('published_version_id')->with('publishedVersion')->get() as $page) {
            if ($page->current_version_id !== $page->published_version_id) {
                $skipped[] = $page->path;

                continue;
            }
            if (self::fixPage($pages, $page)) {
                $changed[] = $page->path;
            }
        }
        PageCache::flush();

        return ['pages' => $changed, 'skipped' => $skipped];
    }

    private static function fixPage(PageService $pages, Page $page): bool
    {
        $version = $page->publishedVersion;
        $seo = (array) $version->seo;
        $blocks = $version->blocks;
        $path = $page->path;

        if (isset(self::TITLES[$path])) {
            $len = mb_strlen(trim((string) ($seo['title'] ?? '')));
            if ($len < 30 || $len > 65) {
                $seo['title'] = $seo['og_title'] = self::TITLES[$path];
            }
        }
        if (isset(self::DESCRIPTIONS[$path])) {
            $len = mb_strlen(trim((string) ($seo['description'] ?? '')));
            if ($len < 70 || $len > 160) {
                $seo['description'] = self::DESCRIPTIONS[$path];
            }
        }
        if (in_array($path, self::INFO, true)) {
            $seo['page_role'] = 'info';
        }
        if (in_array($path, self::NOINDEX, true)) {
            $seo['noindex'] = true;
        }
        if (isset(self::H1[$path])) {
            [$old, $new] = self::H1[$path];
            foreach ($blocks as $i => $b) {
                $html = (string) ($b['html'] ?? '');
                $blocks[$i]['html'] = (string) preg_replace_callback('~<h1\b([^>]*)>(.*?)</h1>~su', function ($m) use ($old, $new) {
                    return trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($m[2]), ENT_QUOTES | ENT_HTML5, 'UTF-8'))) === $old
                        ? '<h1'.$m[1].'>'.e($new).'</h1>' : $m[0];
                }, $html);
            }
        }
        if (isset(self::GEO[$path])) {
            [$location, $specialty, $label, $services] = self::GEO[$path];
            $uids = array_column($blocks, 'uid');
            if ($services !== null && ! in_array('sv-geo-servicii', $uids, true)) {
                $blocks[] = ['uid' => 'sv-geo-servicii', 'type' => 'html', 'label' => 'Terapii de recuperare (listă automată)', 'hidden' => false,
                    'html' => '<div data-sv-widget="servicii" data-group="recuperare"'.($services > 0 ? ' data-limit="'.$services.'"' : '').'></div>'];
            }
            if (! in_array('sv-geo-zona', $uids, true)) {
                $blocks[] = ['uid' => 'sv-geo-zona', 'type' => 'html', 'label' => 'Localitățile din zonă (hartă Sevalia, automat)', 'hidden' => false,
                    'html' => '<div data-sv-widget="zona" data-location="'.$location.'" data-specialty="'.$specialty.'" data-label="'.e($label).'"></div>'];
            }
        }

        if ($blocks === $version->blocks && $seo == (array) $version->seo) {
            return false;
        }
        $new = $pages->saveVersion($page, $blocks, $seo, (array) $version->settings, null, null, self::NOTE);
        $pages->publish($page->fresh(), $new, null);

        return true;
    }
}
