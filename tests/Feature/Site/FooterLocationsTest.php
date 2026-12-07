<?php

namespace Tests\Feature\Site;

use App\Modules\Cms\Models\Page;
use App\Modules\Cms\Services\FooterLocations;
use App\Modules\Cms\Services\PageService;
use Tests\TestCase;

/** Subsolul: locațiile ca grilă de carduri, cu Sâncraiu de Mureș (adresa exactă, nu Nazna). */
class FooterLocationsTest extends TestCase
{
    private const FOOTER = '<section class="s_text_block"><div class="container"><div class="row o_grid_mode">'
        .'<div class="o_grid_item g-col-lg-4 col-lg-4 g-height-10" style="grid-area: 1 / 1 / 11 / 5;"><p>© Copyright Sevalia Medica 2026.</p></div>'
        .'<div class="o_colored_level o_grid_item g-col-lg-5 col-lg-5 g-height-18" style="z-index: 3; grid-area: 1 / 8 / 19 / 13;">'
        .'<p>REUMATOLOGIE</p><section class="s_map pt136 pb48" data-map-address="Str. Constandin Hagi Stoian, nr. 3"><div class="map_container"></div></section>'
        .'<p>PEDIATRIE</p><section class="s_map pt56 pb128" data-map-address="str. Ion Heliade Radulescu, nr. 86"><div class="map_container"></div></section>'
        .'<p>BAND</p><section class="s_map pt56 pb128" data-map-address="Strada Păcii 19, 547065 Band"><div class="map_container"></div></section>'
        .'</div></div></div></section>';

    public function test_map_column_becomes_a_grid_of_four_location_cards(): void
    {
        $html = FooterLocations::apply(self::FOOTER);

        $this->assertStringContainsString('class="sv-footer-locs"', $html);
        $this->assertSame(4, substr_count($html, 'class="sv-footer-loc"'));
        $this->assertStringNotContainsString('s_map', $html, 'hărțile puse una sub alta dispar');
        $this->assertStringContainsString('MEDICINĂ DE FAMILIE | PSIHOLOGIE | SÂNCRAIU DE MUREȘ', $html);
        $this->assertStringContainsString(rawurlencode('Strada Principală 98, 547525 Sâncraiu de Mureș, județul Mureș, România'), $html);
        $this->assertStringContainsString('g-height-12', $html);
        $this->assertStringContainsString('grid-area: 1 / 8 / 13 / 13', $html);
        $this->assertStringContainsString('© Copyright Sevalia Medica 2026.', $html, 'restul subsolului rămâne');
        $this->assertSame($html, FooterLocations::apply($html), 'a doua aplicare nu mai schimbă nimic');
    }

    public function test_published_footer_shows_the_cards_and_powered_by_vitim(): void
    {
        $this->seed(\Database\Seeders\ClinicPublicDataSeeder::class);
        $service = app(PageService::class);
        foreach (['/' => '<section><div class="container"><h1>Acasă</h1></div></section>', Page::FOOTER_PATH => self::FOOTER] as $path => $html) {
            $page = Page::create(['path' => $path, 'title' => 'X', 'kind' => $path === '/' ? Page::KIND_PAGE : Page::KIND_GLOBAL]);
            $v = $service->saveVersion($page, [['uid' => 'b', 'type' => 'html', 'label' => 'T', 'hidden' => false, 'html' => $html]], [], [], null, null);
            $service->publish($page->fresh(), $v, null);
        }

        $this->assertTrue(FooterLocations::publish($service));
        $this->assertFalse(FooterLocations::publish($service));
        $this->get('/')->assertOk()->assertSee('Locațiile Sevalia')->assertSee('la giratoriu')
            ->assertSee('<a href="https://www.vitim.ro" rel="noopener">POWERED BY VITIM</a>', false);
    }

    /** Harta unei locații caută ce scrie în Administrare → Locații (ex. coordonatele lipite din Google Maps). */
    public function test_location_maps_follow_the_map_query_from_the_panel(): void
    {
        $this->seed(\Database\Seeders\ClinicPublicDataSeeder::class);
        $service = app(PageService::class);
        \App\Modules\Cms\Services\SancraiuLaunch::run($service);
        $loc = \App\Modules\Clinic\Models\Location::where('slug', 'sancraiu-de-mures')->firstOrFail();
        $loc->update(['map_query' => '46.5469, 24.5170']);

        $html = (string) $this->get(\App\Modules\Cms\Services\SancraiuLaunch::PATH)->assertOk()->getContent();
        $this->assertStringContainsString('maps.google.com/maps?q='.rawurlencode('46.5469, 24.5170').'&amp;t=m', $html);
        $this->assertStringNotContainsString(rawurlencode('Strada Principală 98, 547525'), $html);
    }
}
