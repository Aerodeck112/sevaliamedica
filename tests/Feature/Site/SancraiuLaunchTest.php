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
        $this->assertSame([['08:30', '13:30'], ['14:00', '21:00']], $loc->opening_hours[1] ?? $loc->opening_hours['1']);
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

        $this->assertStringContainsString('<title>Medicină de familie și psihologie Sâncraiu de Mureș | Sevalia</title>', $html);
        $this->assertMatchesRegularExpression('~<h1[^>]*><strong>Medicină de familie &amp; Consiliere Psihologică în Sâncraiu de Mureș</strong></h1>~', $html);
        $this->assertStringContainsString('pe strada Principală nr. 98, la giratoriu.', $html);
        $this->assertStringContainsString('din Sâncraiu de Mureș și Nazna.', $html);
        $this->assertStringContainsString('aceeași grijă cu care v-am obișnuit la Sevalia', $html);
        $this->assertStringContainsString('pediatrie, cardiologie pediatrică, neurologie și psihiatrie', $html);
        // Programul: medicul de familie (cabinet + teren) și psihologul.
        $this->assertStringContainsString('Dr. Tovissi Gabriela — medic de familie', $html);
        $this->assertStringContainsString('<th scope="row">Marți</th><td>15:00 – 21:00</td><td>14:00 – 15:00</td>', $html);
        $this->assertStringContainsString('Godan Ioana — psiholog', $html);
        // Harta caută adresa în Sâncraiu de Mureș (codul poștal 547525), nu în satul Nazna.
        $this->assertStringContainsString(rawurlencode('Strada Principală 98, 547525 Sâncraiu de Mureș, județul Mureș, România'), $html);
        $this->assertStringContainsString('<th scope="row">Vineri</th><td>15:00 – 19:00</td>', $html);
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

    /** Instalare care a primit pagina în 0.9.11 (fără program): textele și programul se aplică o singură dată. */
    public function test_refresh_updates_the_automatic_page_but_not_an_edited_one(): void
    {
        $service = app(PageService::class);
        SancraiuLaunch::run($service);
        $page = Page::where('path', SancraiuLaunch::PATH)->firstOrFail();
        // Starea din 0.9.11: textul vechi, nota versiunii automate, locația fără program.
        $v = $service->saveVersion($page, [['uid' => 'v', 'type' => 'html', 'label' => 'T', 'hidden' => false, 'html' => '<section><h1>Medicină de familie în Sâncraiu de Mureș</h1><p>chiar la giratoriu</p></section>']],
            ['title' => 'Medicină de familie Sâncraiu de Mureș | Sevalia Medica'], [], null, null, \App\Modules\Cms\Services\SancraiuPage::NOTE);
        $service->publish($page->fresh(), $v, null);
        Location::where('slug', 'sancraiu-de-mures')->update(['opening_hours' => null]);

        $result = \App\Modules\Cms\Services\SancraiuPage::refresh($service);
        $this->assertTrue($result['page']);
        $this->assertTrue($result['location']);
        $this->get(SancraiuLaunch::PATH)->assertSee('Dr. Tovissi Gabriela')->assertDontSee('chiar la giratoriu')
            ->assertSee('<title>Medicină de familie și psihologie Sâncraiu de Mureș | Sevalia</title>', false);
        $this->assertFalse(\App\Modules\Cms\Services\SancraiuPage::refresh($service)['page'], 'a doua oară nu mai schimbă nimic');

        // O pagină editată din CMS (altă notă) nu se suprascrie.
        $v = $service->saveVersion($page->fresh(), [['uid' => 'e', 'type' => 'html', 'label' => 'T', 'hidden' => false, 'html' => '<section><h1>Text scris de clinică</h1></section>']], [], [], null, null, 'editat');
        $service->publish($page->fresh(), $v, null);
        \App\Modules\Cms\Services\SancraiuPage::refresh($service);
        $this->get(SancraiuLaunch::PATH)->assertSee('Text scris de clinică');
    }
}
