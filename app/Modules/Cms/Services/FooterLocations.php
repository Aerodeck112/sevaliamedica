<?php

namespace App\Modules\Cms\Services;

use App\Modules\Cms\Models\Page;
use DOMDocument;
use DOMElement;
use DOMXPath;

/**
 * Locațiile din subsol, aranjate ca grilă de carduri (2 × 2 pe desktop, una sub alta pe telefon): specialitățile,
 * adresa și o hartă mică pentru fiecare locație. Înlocuiește coloana cu hărțile puse una sub alta (preluate de pe
 * siteul vechi și completate cu Band), cerută de clinică la 2026-12-07 odată cu locația Sâncraiu de Mureș.
 *
 * Se aplică subsolului publicat (versiune nouă, cu istoric) și după importul unei instalări noi; idempotent.
 * Clasă nouă, încărcată din versiunea care se instalează (migrarea rulează cu codul vechi).
 */
final class FooterLocations
{
    public const MARKER = 'sv-footer-locs';

    public const HEADING = '<p class="sv-footer-locs__heading">Locațiile Sevalia</p>';

    /** Linkul spre harta județului (Sevalia Hub). */
    public const MORE = '<p class="sv-footer-locs__more"><a href="/zona-mures">Harta județului Mureș: toate localitățile →</a></p>';

    /** Titlu (ca în subsolul original), adresa afișată, căutarea pe hartă, linkul, locația (pentru LocationMaps). */
    public const LOCATIONS = [
        ['REUMATOLOGIE | REABILITARE MEDICALĂ | MEDICINĂ INTERNĂ', 'str. Constandin Hagi Stoian nr. 3C, Târgu Mureș (cartier Unirii)', 'Str. Constandin Hagi Stoian, nr. 3, Târgu Mureș', '/locatii#unirii', 'cartier-unirii'],
        ['PEDIATRIE | NEUROLOGIE | PSIHIATRIE', 'str. Ion Heliade Rădulescu, Târgu Mureș (cartier Maurer)', 'str. Ion Heliade Radulescu, nr. 86, Târgu Mureș', '/sevalia-cabinet-maurer-mures', 'cartier-maurer'],
        ['MEDICINĂ DE FAMILIE | BAND', 'Strada Păcii 19, Band, jud. Mureș', 'Strada Păcii 19, 547065 Band', '/medicina-de-familie-band-mures', 'band'],
        ['MEDICINĂ DE FAMILIE | PSIHOLOGIE | SÂNCRAIU DE MUREȘ', 'str. Principală nr. 98, Sâncraiu de Mureș — la giratoriu', '46.5510076, 24.526374', '/medicina-de-familie-sancraiu-de-mures', 'sancraiu-de-mures'],
    ];

    public static function html(): string
    {
        $cards = '';
        foreach (self::LOCATIONS as [$title, $address, $query, $link, $slug]) {
            $src = 'https://maps.google.com/maps?q='.rawurlencode($query).'&amp;t=m&amp;z=15&amp;ie=UTF8&amp;iwloc=&amp;output=embed';
            $cards .= '<div class="sv-footer-loc">'
                .'<p class="sv-footer-loc__title"><a href="'.$link.'">'.e($title).'</a></p>'
                .'<p class="sv-footer-loc__address">'.e($address).'</p>'
                .'<div class="sv-footer-loc__map"><iframe data-location="'.$slug.'" src="'.$src.'" width="100%" height="140" frameborder="0" scrolling="no" loading="lazy" aria-label="Hartă" title="Hartă – '.e($address).'"></iframe></div>'
                .'</div>';
        }

        return '<div class="'.self::MARKER.'">'.self::HEADING.self::MORE.'<div class="sv-footer-locs__grid">'.$cards.'</div></div>';
    }

    /** Înlocuiește conținutul coloanei cu hărți din subsol cu grila de carduri. */
    public static function apply(string $html): string
    {
        if ($html === '' || str_contains($html, self::MARKER) || ! str_contains($html, 's_map')) {
            return $html;
        }
        $doc = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"><div id="sv-root">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $xp = new DOMXPath($doc);
        $column = $xp->query('//div[contains(concat(" ", normalize-space(@class), " "), " o_grid_item ")][.//section[contains(@class, "s_map")]]')->item(0);
        if (! $column instanceof DOMElement) {
            return $html;
        }
        while ($column->firstChild) {
            $column->removeChild($column->firstChild);
        }
        $fragment = $doc->createDocumentFragment();
        $fragment->appendXML(self::xmlSafe(self::html()));
        $column->appendChild($fragment);
        // Grila are rânduri de 50 px: 12 rânduri ajung pentru două rânduri de carduri.
        $column->setAttribute('class', (string) preg_replace('/\bg-height-\d+\b/', 'g-height-12', $column->getAttribute('class')));
        $column->setAttribute('style', (string) preg_replace('~grid-area:\s*1\s*/\s*8\s*/\s*\d+\s*/\s*13~', 'grid-area: 1 / 8 / 13 / 13', $column->getAttribute('style')));

        $root = $doc->getElementById('sv-root');
        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $doc->saveHTML($child);
        }

        return $out;
    }

    /** Publică subsolul cu grila (versiune nouă). Întoarce true dacă s-a schimbat ceva. */
    public static function publish(PageService $pages): bool
    {
        $footer = Page::where('path', Page::FOOTER_PATH)->with('publishedVersion')->first();
        $version = $footer?->publishedVersion;
        if (! $version || $footer->current_version_id !== $footer->published_version_id) {
            return false;
        }
        $blocks = $version->blocks;
        $changed = false;
        foreach ($blocks as $i => $b) {
            if (is_string($b['html'] ?? null)) {
                $new = self::apply($b['html']);
                if ($new !== $b['html']) {
                    $blocks[$i]['html'] = $new;
                    $changed = true;
                }
            }
        }
        if (! $changed) {
            return false;
        }
        $new = $pages->saveVersion($footer, $blocks, (array) $version->seo, (array) $version->settings, null, null, 'Subsol: locațiile ca grilă de carduri, cu Sâncraiu de Mureș');
        $pages->publish($footer->fresh(), $new, null);

        return true;
    }

    /** appendXML cere XML: entitățile HTML devin caractere. */
    private static function xmlSafe(string $html): string
    {
        return str_replace('&nbsp;', '&#160;', $html);
    }
}
