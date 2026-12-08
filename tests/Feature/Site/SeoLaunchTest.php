<?php

namespace Tests\Feature\Site;

use App\Modules\Cms\Models\Page;
use App\Modules\Cms\Services\PageService;
use App\Modules\Cms\Services\SancraiuLaunch;
use App\Modules\Cms\Services\SeoLaunch;
use App\Modules\Cms\Services\SiteFixes;
use App\Modules\Site\Services\Hub\HubSetup;
use App\Modules\Site\Services\Hub\MuresArea;
use App\Modules\Site\Services\Hub\Widgets;
use Database\Seeders\ClinicPublicDataSeeder;
use Tests\TestCase;

/** SEO 100 și geo-SEO pe paginile de servicii (0.10.1). */
class SeoLaunchTest extends TestCase
{
    private function page(string $path, string $title, string $html, array $seo = []): Page
    {
        $service = app(PageService::class);
        $page = Page::create(['path' => $path, 'title' => $title, 'kind' => Page::KIND_PAGE]);
        $v = $service->saveVersion($page, [['uid' => 'b', 'type' => 'html', 'label' => 'T', 'hidden' => false, 'html' => $html]], $seo, [], null, null);
        $service->publish($page->fresh(), $v, null);

        return $page->fresh();
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ClinicPublicDataSeeder::class);
        $this->page('/', 'Acasă', '<section><div class="container"><h1>Acasă</h1></div></section>', ['description' => str_repeat('Clinică de recuperare. ', 12)]);
        // Locațiile Band și Sâncraiu, /locatii și /neurologie, ca pe site.
        SiteFixes::run(app(PageService::class));
        SancraiuLaunch::run(app(PageService::class));
        foreach (['/kinetoterapie', '/locatii', '/servicii', '/contactus'] as $path) {
            Page::where('path', $path)->exists() || $this->page($path, 'Pagina', '<section><div class="container"><h1>Pagina</h1><p>Text.</p></div></section>',
                ['title' => 'Kinetoterapie Târgu Mureș pentru adulți și copii | SEVALIA', 'description' => 'Kinetoterapie la Sevalia: programe pentru adulți și copii.']);
        }
        $this->page('/recuperare-medicala-mures', 'Recuperare', '<section><div class="container"><h1> Recuperare Medicală SEVALIA </h1><p>Recuperare AVC.</p></div></section>',
            ['title' => 'Recuperare medicală Târgu Mureș | SEVALIA', 'description' => 'Recuperare medicală în Târgu Mureș, Mureș: leziuni sportive, posttraumatism, AVC, proteză de șold.']);
        $this->page('/contactus-thank-you', 'Thanks', '<section><h1></h1></section>');
        $neuro = Page::where('path', '/neurologie')->first();
        $v = $neuro->publishedVersion;
        $service = app(PageService::class);
        $new = $service->saveVersion($neuro, $v->blocks, ['description' => 'Descriere scrisă din panou, în limite: consultații de neurologie la cabinetul Sevalia Maurer.'] + (array) $v->seo, [], null, null);
        $service->publish($neuro->fresh(), $new, null);
        HubSetup::run();
    }

    public function test_fixes_meta_h1_roles_and_adds_geo_sections_once(): void
    {
        $result = SeoLaunch::run(app(PageService::class));
        $this->assertContains('/recuperare-medicala-mures', $result['pages']);

        $home = Page::where('path', '/')->first()->publishedVersion;
        $this->assertSame(SeoLaunch::DESCRIPTIONS['/'], $home->seo['description']);
        // O descriere deja în limite (schimbată de clinică) rămâne.
        $this->assertStringStartsWith('Descriere scrisă din panou', Page::where('path', '/neurologie')->first()->publishedVersion->seo['description']);
        $this->assertTrue(Page::where('path', '/contactus-thank-you')->first()->publishedVersion->seo['noindex']);
        $this->assertSame('info', Page::where('path', '/locatii')->first()->publishedVersion->seo['page_role']);

        $html = (string) $this->get('/recuperare-medicala-mures')->assertOk()->getContent();
        $this->assertStringContainsString('>Recuperare medicală în Târgu Mureș</h1>', $html);
        $this->assertStringContainsString('Recuperare medicală la Sevalia Târgu Mureș – cartier Unirii', $html);
        $this->assertStringContainsString('href="/zona-mures/sancraiu-de-mures"', $html);
        $this->assertStringContainsString('href="/kinetoterapie">Kinetoterapie pentru adulți și copii</a>', $html);
        $this->assertStringNotContainsString('data-sv-widget', $html);
        $this->get('/neurologie')->assertSee('Sevalia Târgu Mureș – cartier Maurer', false);

        // A doua rulare nu mai schimbă nimic.
        $this->assertSame([], SeoLaunch::run(app(PageService::class))['pages']);
    }

    public function test_page_with_unpublished_draft_is_left_alone(): void
    {
        $page = Page::where('path', '/recuperare-medicala-mures')->first();
        app(PageService::class)->saveVersion($page, $page->publishedVersion->blocks, (array) $page->publishedVersion->seo, [], null, null);
        $result = SeoLaunch::run(app(PageService::class));
        $this->assertContains('/recuperare-medicala-mures', $result['skipped']);
        $this->get('/recuperare-medicala-mures')->assertSee('Recuperare Medicală SEVALIA');
    }

    public function test_zone_lists_the_communes_closest_to_each_location(): void
    {
        $area = app(MuresArea::class);
        $band = $area->zone('band', 'medicina-de-familie');
        $this->assertSame('band', $band[0]['slug']);
        $this->assertLessThanOrEqual(12, count($band));
        // Pentru neurologie (doar la Maurer) toate localitățile țin de Maurer: primele sunt cele mai apropiate.
        $this->assertCount(12, $area->zone('cartier-maurer', 'neurologie'));
        $this->assertSame([], $area->zone('nu-exista'));
        $this->assertSame('Electroterapie', Widgets::serviceName('Electroterapie Târgu Mureș | SEVALIA', 'ELECTROTERAPIE'));
        $this->assertSame('Masaj terapeutic', Widgets::serviceName('Masaj terapeutic Târgu Mureș – masaj medical | SEVALIA', 'MASAJ'));
    }
}
