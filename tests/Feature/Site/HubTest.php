<?php

namespace Tests\Feature\Site;

use App\Modules\Clinic\Models\Location;
use App\Modules\Clinic\Models\Specialty;
use App\Modules\Cms\Models\MenuItem;
use App\Modules\Cms\Models\Page;
use App\Modules\Cms\Services\HubLaunch;
use App\Modules\Cms\Services\PageService;
use App\Modules\Cms\Services\SancraiuLaunch;
use App\Modules\Cms\Services\SiteFixes;
use App\Modules\Identity\Roles;
use App\Modules\Marketing\Services\PageAnalyzer;
use App\Modules\Site\Services\Hub\HubSetup;
use App\Modules\Site\Services\Hub\MuresArea;
use Database\Seeders\ClinicPublicDataSeeder;
use Tests\TestCase;

/** Sevalia Hub: harta județului Mureș, paginile localităților, specialitățile, secțiunile de pe prima pagină. */
class HubTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ClinicPublicDataSeeder::class);
        $service = app(PageService::class);
        foreach (['/' => 'Acasă', '/contactus' => 'Contact', '/servicii' => 'Servicii'] as $path => $title) {
            $page = Page::create(['path' => $path, 'title' => $title, 'kind' => Page::KIND_PAGE]);
            $v = $service->saveVersion($page, [['uid' => 'b', 'type' => 'html', 'label' => 'T', 'hidden' => false, 'html' => '<section><div class="container"><h1>'.$title.'</h1><p>Text.</p></div></section>']], [], [], null, null);
            $service->publish($page->fresh(), $v, null);
        }
        SiteFixes::run($service); // /locatii și meniul „Locații”
        SancraiuLaunch::run($service);
    }

    private function score(string $path): array
    {
        $html = (string) $this->get($path)->assertOk()->getContent();
        $result = app(PageAnalyzer::class)->analyze($html, $path, rtrim((string) config('sevalia.site.canonical_host', config('app.url')), '/'));

        return array_values(array_map(fn ($i) => $i['message'], array_filter($result['issues'], fn ($i) => $i['severity'] !== 'info')));
    }

    public function test_setup_fills_confirmed_data_once_and_keeps_panel_edits(): void
    {
        $first = HubSetup::run();
        $this->assertSame(4, $first['locations']);
        $this->assertSame(['medicina-de-familie', 'psihologie'], Location::where('slug', 'sancraiu-de-mures')->first()->specialties->pluck('slug')->sort()->values()->all());
        $this->assertSame(['cardiologie-pediatrica', 'neurologie', 'pediatrie', 'psihiatrie'], Location::where('slug', 'cartier-maurer')->first()->specialties->pluck('slug')->sort()->values()->all());
        $this->assertSame('/medicina-de-familie-sancraiu-de-mures', Location::where('slug', 'sancraiu-de-mures')->value('site_path'));

        // Ce schimbă clinica din panou rămâne.
        Location::where('slug', 'band')->update(['latitude' => 46.58, 'site_summary' => 'Text din panou']);
        Location::where('slug', 'band')->first()->specialties()->sync([Specialty::where('slug', 'medicina-de-familie')->value('id'), Specialty::where('slug', 'psihologie')->value('id')]);
        HubSetup::run();
        $band = Location::where('slug', 'band')->first();
        $this->assertSame(46.58, $band->latitude);
        $this->assertSame('Text din panou', $band->site_summary);
        $this->assertCount(2, $band->specialties);
    }

    public function test_county_data_has_every_unit_and_village(): void
    {
        $area = app(MuresArea::class);
        $this->assertCount(102, $area->uats());
        $panet = $area->uat('panet');
        $this->assertSame('comună', $panet['type']);
        $this->assertContains('Berghia', array_column($panet['villages'], 'name'));
        $this->assertSame('547451', collect($panet['villages'])->firstWhere('name', 'Berghia')['postal']);
        $this->assertEqualsWithDelta(0, MuresArea::km(46.55, 24.52, 46.55, 24.52), 0.001);
        $this->assertEqualsWithDelta(111.2, MuresArea::km(46.0, 24.0, 47.0, 24.0), 0.5);
    }

    public function test_hub_pages_render_with_a_perfect_seo_score(): void
    {
        HubSetup::run();
        foreach (['/zona-mures', '/specialitati', '/zona-mures/panet', '/zona-mures/targu-mures', '/zona-mures/sangeorgiu-de-padure', '/zona-mures/band'] as $path) {
            $this->assertSame([], $this->score($path), $path);
        }
        $this->get('/zona-mures/panet')
            ->assertSee('<h1>Servicii medicale Sevalia pentru comuna Pănet</h1>', false)
            ->assertSee('Berghia')->assertSee('547451')
            ->assertSee('Sevalia Sâncraiu de Mureș')
            ->assertSee('în linie dreaptă');
        $this->get('/zona-mures')->assertSee('Sevalia Band')->assertSee('/zona-mures/reghin', false);
        $this->get('/specialitati')->assertSee('Reumatologie')->assertSee('Cardiologie pediatrică')->assertSee('Psihologie');
        $this->get('/zona-mures/nu-exista')->assertNotFound();
    }

    public function test_search_map_data_and_sitemap(): void
    {
        HubSetup::run();
        $this->get('/zona-mures/cauta?localitate=Berghia')->assertRedirect('/zona-mures/panet#berghia');
        $this->get('/zona-mures/cauta?localitate=Pănet')->assertRedirect('/zona-mures/panet');
        $this->get('/zona-mures/cauta?localitate=Atlantida')->assertRedirect('/zona-mures?negasit=1#cauta');

        $map = $this->getJson('/zona-mures/harta.json?v=1')->assertOk()->json();
        $this->assertCount(102, $map['uats']);
        $this->assertCount(476, $map['places']);
        $this->assertCount(4, $map['locations']);
        $this->assertNotSame('', $map['county']);

        $this->get('/sitemap.xml')->assertSee('/zona-mures/panet')->assertSee('/specialitati');
    }

    public function test_launch_adds_home_sections_menu_and_footer_link_once(): void
    {
        $first = HubLaunch::run(app(PageService::class));
        $this->assertTrue($first['home']);
        $this->assertTrue($first['menu']);
        $again = HubLaunch::run(app(PageService::class));
        $this->assertFalse($again['home']);
        $this->assertFalse($again['menu']);

        $this->assertStringContainsString('/zona-mures', MenuItem::where('label', 'Locații')->first()->mega_block['html']);
        $html = (string) $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('data-hub-map="/zona-mures/harta.json?v=', $html);
        $this->assertStringContainsString('data-fb-page="https://www.facebook.com/SevaliaMedica/"', $html);
        // Facebook nu se încarcă din HTML: doar după consimțământ sau clic (site/facebook.js).
        $this->assertStringNotContainsString('facebook.com/plugins', $html);
    }

    public function test_coordinates_and_specialties_are_editable_in_the_panel(): void
    {
        HubSetup::run();
        $this->actingAsRole(Roles::MANAGER);
        $loc = Location::where('slug', 'band')->firstOrFail();
        $this->get(route('panou.clinic.locations.edit', $loc->id))->assertOk()->assertSee('Latitudine')->assertSee('Specialități în această locație');
        $this->put(route('panou.clinic.locations.update', $loc->id), [
            'name' => $loc->name, 'address' => $loc->address, 'city' => $loc->city, 'is_active' => 1,
            'latitude' => '46.5801', 'longitude' => '24.3712',
            'specialties' => [Specialty::where('slug', 'medicina-de-familie')->value('id')],
            'site_path' => '/medicina-de-familie-band-mures', 'site_summary' => 'Medicină de familie, centru de permanență',
        ])->assertRedirect();
        $this->assertEqualsWithDelta(46.5801, $loc->fresh()->latitude, 0.00001);
        $this->put(route('panou.clinic.locations.update', $loc->id), ['name' => $loc->name, 'latitude' => '99'])->assertSessionHasErrors('latitude');
    }
}
