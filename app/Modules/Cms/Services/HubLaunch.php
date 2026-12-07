<?php

namespace App\Modules\Cms\Services;

use App\Modules\Cms\Models\MenuItem;
use App\Modules\Cms\Models\Page;
use App\Modules\Site\Services\Hub\HubSetup;
use App\Modules\Site\Services\PageCache;

/**
 * Sevalia Hub (cerut de clinică la 2026-12-07): datele rețelei (HubSetup), două secțiuni noi pe prima pagină
 * (harta interactivă a județului Mureș și postările de pe Facebook), linkul „Harta județului Mureș” în meniul
 * „Locații” și în subsol. Textele existente ale paginilor nu se modifică; se adaugă doar secțiuni și linkuri.
 *
 * Idempotent; o pagină cu ciornă nepublicată nu se atinge. Clasă nouă, încărcată din versiunea care se instalează.
 */
final class HubLaunch
{
    public const NOTE = 'Sevalia Hub: harta județului Mureș și Facebook';

    /** Aceleași texte ca în FooterLocations (copiate aici: la actualizare, clasa veche FooterLocations nu le are). */
    private const FOOTER_HEADING = '<p class="sv-footer-locs__heading">Locațiile Sevalia</p>';

    private const FOOTER_MORE = '<p class="sv-footer-locs__more"><a href="/zona-mures">Harta județului Mureș: toate localitățile →</a></p>';

    /** @return array<string, mixed> */
    public static function run(PageService $pages): array
    {
        $result = ['data' => HubSetup::run(), 'home' => self::home($pages), 'menu' => self::menu(), 'footer' => self::footer($pages)];
        PageCache::flush();

        return $result;
    }

    /** @return list<array<string, mixed>> */
    public static function homeBlocks(): array
    {
        return [
            ['uid' => 'sv-hub-harta', 'type' => 'html', 'label' => 'Rețeaua Sevalia în județul Mureș (hartă)', 'hidden' => false, 'html' => '<section class="sv-home-hub pt48 pb48 o_colored_level" id="harta-mures"><div class="container">'
                .'<p class="sv-hub__eyebrow">Rețeaua Sevalia</p>'
                .'<h2>Sevalia, aproape de dumneavoastră în tot județul Mureș</h2>'
                .'<p class="lead">Specialiști în Târgu Mureș, în cartierele Unirii și Maurer, și medicină de familie în Sâncraiu de Mureș și Band. Scrieți localitatea în care locuiți și vedeți cea mai apropiată locație Sevalia.</p>'
                .'<div data-sv-widget="harta-mures"></div>'
                .'<p class="pt16"><a class="sv-hub__btn" href="/zona-mures">Toate localitățile din județul Mureș</a> <a class="sv-hub__btn sv-hub__btn--ghost" href="/specialitati">Toate specialitățile</a></p>'
                .'</div></section>'],
            ['uid' => 'sv-hub-facebook', 'type' => 'html', 'label' => 'Postările de pe Facebook', 'hidden' => false, 'html' => '<section class="pt48 pb48 o_colored_level" id="facebook"><div class="container">'
                .'<div data-sv-widget="facebook"></div>'
                .'</div></section>'],
        ];
    }

    private static function home(PageService $pages): bool
    {
        $page = Page::where('path', '/')->with('publishedVersion')->first();
        $version = $page?->publishedVersion;
        if (! $version || $page->current_version_id !== $page->published_version_id) {
            return false;
        }
        $blocks = $version->blocks;
        if (collect($blocks)->contains(fn ($b) => str_contains((string) ($b['html'] ?? ''), 'data-sv-widget="harta-mures"'))) {
            return false;
        }
        $new = $pages->saveVersion($page, array_merge($blocks, self::homeBlocks()), (array) $version->seo, (array) $version->settings, null, null, self::NOTE);
        $pages->publish($page->fresh(), $new, null);

        return true;
    }

    private static function menu(): bool
    {
        $item = MenuItem::where('menu', 'header')->whereNull('parent_id')->where('label', 'Locații')->first();
        $mega = (array) ($item?->mega_block ?? []);
        $html = (string) ($mega['html'] ?? '');
        if ($html === '' || str_contains($html, '/zona-mures')) {
            return false;
        }
        $col = '<div class="col-12 col-sm py-2 d-flex align-items-center o_colored_level"><nav class="nav flex-column">'
            .'<a href="/zona-mures" class="nav-link px-2 rounded text-wrap"><i class="fa fa-map s_mega_menu_little_icons_icon fa-fw me-2"></i> <b style="display: inline-block;">Harta județului Mureș</b>'
            .'<br><span class="small text-muted ms-4">Toate localitățile și cea mai apropiată locație</span></a></nav></div>';
        $pos = strpos($html, '<div class="p-4 s_mega_menu_gray_area');
        $mega['html'] = $pos !== false ? substr($html, 0, $pos).$col.substr($html, $pos) : $html;
        $item->forceFill(['mega_block' => $mega])->save();

        return true;
    }

    private static function footer(PageService $pages): bool
    {
        $footer = Page::where('path', Page::FOOTER_PATH)->with('publishedVersion')->first();
        $version = $footer?->publishedVersion;
        if (! $version || $footer->current_version_id !== $footer->published_version_id) {
            return false;
        }
        $blocks = $version->blocks;
        $changed = false;
        foreach ($blocks as $i => $b) {
            $html = (string) ($b['html'] ?? '');
            if (str_contains($html, self::FOOTER_HEADING) && ! str_contains($html, '/zona-mures')) {
                $blocks[$i]['html'] = str_replace(self::FOOTER_HEADING, self::FOOTER_HEADING.self::FOOTER_MORE, $html);
                $changed = true;
            }
        }
        if (! $changed) {
            return false;
        }
        $new = $pages->saveVersion($footer, $blocks, (array) $version->seo, (array) $version->settings, null, null, self::NOTE);
        $pages->publish($footer->fresh(), $new, null);

        return true;
    }
}
