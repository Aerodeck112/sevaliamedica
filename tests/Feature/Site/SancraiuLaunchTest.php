<?php

namespace Tests\Feature\Site;

use App\Modules\Clinic\Models\Location;
use App\Modules\Cms\Models\MenuItem;
use App\Modules\Cms\Models\Page;
use App\Modules\Cms\Services\PageService;
use App\Modules\Cms\Services\SancraiuLaunch;
use App\Modules\Cms\Services\SiteFixes;
use App\Modules\Marketing\Services\PageAnalyzer;
use App\Modules\Site\Services\Announcement;
use Database\Seeders\ClinicPublicDataSeeder;
use Tests\TestCase;

/** Locația Sevalia Sâncraiu de Mureș: pagina dedicată (SEO 100), locația, /locatii, meniul și anunțul. */
class SancraiuLaunchTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ClinicPublicDataSeeder::class);
        $service = app(PageService::class);
        $home = Page::create(['path' => '/', 'title' => 'Acasă', 'kind' => Page::KIND_PAGE]);
        $v = $service->saveVersion($home, [['uid' => 'h', 'type' => 'html', 'label' => 'T', 'hidden' => false, 'html' => '<section><div class="container"><h1>Acasă</h1><p>Text.</p></div></section>']], [], [], null, null);
        $service->publish($home->fresh(), $v, null);
        $contact = Page::create(['path' => '/contactus', 'title' => 'Contact', 'kind' => Page::KIND_PAGE]);
        $v = $service->saveVersion($contact, [['uid' => 'c', 'type' => 'html', 'label' => 'T', 'hidden' => false, 'html' => '<section><div class="container"><h1>Contact</h1></div></section>']], [], [], null, null);
        $service->publish($contact->fresh(), $v, null);
        SiteFixes::run($service); // /locatii și meniul „Locații”, ca pe siteul real
    }

    public function test_launch_creates_everything_once(): void
    {
        $first = SancraiuLaunch::run(app(PageService::class));
        $this->assertSame(['location' => true, 'page' => true, 'locations_page' => true, 'menu' => true, 'announcement' => true], $first);
        $this->assertSame(['location' => false, 'page' => false, 'locations_page' => false, 'menu' => false, 'announcement' => false], SancraiuLaunch::run(app(PageService::class)));

        $loc = Location::where('slug', 'sancraiu-de-mures')->firstOrFail();
        $this->assertSame('0759 023 105', $loc->phone);
        $this->assertSame('giratoriu@sevalia.ro', $loc->email);
        $this->assertDatabaseHas('specialties', ['slug' => 'medicina-de-familie', 'is_active' => true]);
        $this->assertDatabaseHas('specialties', ['slug' => 'psihologie', 'is_active' => true]);

        $this->get('/locatii')->assertOk()->assertSee('Sâncraiu de Mureș')->assertSee(SancraiuLaunch::PATH, false);
        $this->assertStringContainsString(SancraiuLaunch::PATH, MenuItem::where('label', 'Locații')->first()->mega_block['html']);
        // Datele structurate (MedicalClinic) includ automat locația nouă.
        $this->get('/')->assertSee('str. Principală nr. 98 (la giratoriu)', false)->assertSee('Sâncraiu de Mureș', false);
    }

    public function test_dedicated_page_has_a_perfect_seo_score(): void
    {
        SancraiuLaunch::run(app(PageService::class));
        $html = (string) $this->get(SancraiuLaunch::PATH)->assertOk()->getContent();

        $this->assertStringContainsString('<title>Medicină de familie Sâncraiu de Mureș | Sevalia Medica</title>', $html);
        $this->assertSame(1, preg_match_all('~<h1\b~', $html));
        $this->assertStringContainsString('tel:0759023105', $html);
        $this->assertStringContainsString('giratoriu@sevalia.ro', $html);

        $result = app(PageAnalyzer::class)->analyze($html, SancraiuLaunch::PATH, 'https://www.sevalia.ro');
        $problems = array_values(array_filter($result['issues'], fn ($i) => $i['severity'] !== 'info'));
        $this->assertSame([], $problems, json_encode($problems, JSON_UNESCAPED_UNICODE));
        $this->assertSame(100, PageAnalyzer::score($result['issues']));
    }

    public function test_announcement_shows_on_site_but_not_on_its_own_page(): void
    {
        SancraiuLaunch::run(app(PageService::class));

        $this->get('/')->assertSee('id="sv-announce"', false)->assertSee('Am deschis în Sâncraiu de Mureș!');
        $this->get(SancraiuLaunch::PATH)->assertDontSee('id="sv-announce"', false);

        app(Announcement::class)->save(['active' => true, 'title' => 'Anunț expirat', 'until' => now()->subDay()->toDateString()]);
        $this->get('/')->assertDontSee('id="sv-announce"', false);
    }

    public function test_announcement_is_editable_from_site_settings(): void
    {
        $this->actingAsRole(\App\Modules\Identity\Roles::EDITOR_SITE);
        $this->get(route('panou.cms.settings.edit'))->assertOk()->assertSee('Anunț pe site');
        $this->put(route('panou.cms.settings.update'), ['announcement' => ['active' => 1, 'title' => 'Program de sărbători', 'text' => 'Între 24 și 26 decembrie cabinetele sunt închise.', 'link' => '/locatii', 'button' => 'Detalii', 'until' => '2027-01-05']])
            ->assertSessionHasNoErrors();
        $this->assertSame('Program de sărbători', app(Announcement::class)->config()['title']);
        $this->put(route('panou.cms.settings.update'), ['announcement' => ['active' => 1, 'title' => 'X', 'link' => 'javascript:alert(1)']])->assertSessionHasErrors('announcement.link');
    }
}
