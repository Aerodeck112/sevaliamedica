<?php

namespace Tests\Feature\Site;

use App\Modules\Clinic\Models\Location;
use App\Modules\Clinic\Models\StaffMember;
use App\Modules\Cms\Models\Page;
use App\Modules\Cms\Services\PageService;
use App\Modules\Cms\Services\SancraiuLaunch;
use App\Modules\Cms\Services\SancraiuStaff;
use App\Modules\Scheduling\Models\StaffSchedule;
use App\Modules\Site\Services\TeamBlock;
use Database\Seeders\ClinicPublicDataSeeder;
use Tests\TestCase;

/** Sâncraiu de Mureș: numele „Gabriella” și medicii în Clinică → Personal (formularul de programare). */
class SancraiuStaffTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ClinicPublicDataSeeder::class);
        $service = app(PageService::class);
        $home = Page::create(['path' => '/', 'title' => 'Acasă', 'kind' => Page::KIND_PAGE]);
        $v = $service->saveVersion($home, [['uid' => 'h', 'type' => 'html', 'label' => 'T', 'hidden' => false, 'html' => '<section><div class="container"><h1>Acasă</h1></div></section>']], [], [], null, null);
        $service->publish($home->fresh(), $v, null);
        SancraiuLaunch::run($service);
        // Ca pe siteul instalat înainte de corectură: pagina cu „Gabriela”.
        $page = Page::where('path', SancraiuLaunch::PATH)->first();
        $old = $page->publishedVersion;
        $blocks = array_map(fn ($b) => ['html' => str_replace('Tovissi Gabriella', 'Tovissi Gabriela', $b['html'])] + $b, $old->blocks);
        $seo = array_map(fn ($s) => is_string($s) ? str_replace('Tovissi Gabriella', 'Tovissi Gabriela', $s) : $s, (array) $old->seo);
        $v = $service->saveVersion($page, $blocks, $seo, [], null, null);
        $service->publish($page->fresh(), $v, null);
    }

    public function test_fixes_the_name_and_adds_both_people_with_their_cabinet_hours_once(): void
    {
        $this->get(SancraiuLaunch::PATH)->assertSee('Tovissi Gabriela')->assertDontSee('Gabriella');

        $result = SancraiuStaff::run(app(PageService::class));
        $this->assertSame([SancraiuLaunch::PATH], $result['pages']);
        $this->assertSame(['dr. Tovissi Gabriella', 'Godan Ioana'], $result['staff']);
        $this->assertSame(10, $result['schedules']);

        $html = (string) $this->get(SancraiuLaunch::PATH)->getContent();
        $this->assertStringContainsString('dr. Tovissi Gabriella', $html);
        $this->assertDoesNotMatchRegularExpression('/Tovissi Gabriela(?!l)/u', $html);

        $sancraiu = Location::where('slug', 'sancraiu-de-mures')->first();
        $doctor = StaffMember::where('last_name', 'Tovissi')->firstOrFail();
        $this->assertSame('medic de familie', $doctor->professional_title);
        $this->assertSame(['medicina-de-familie'], $doctor->specialties->pluck('slug')->all());
        $this->assertSame([$sancraiu->id], $doctor->locations->pluck('id')->all());
        // Doar orele de cabinet (fără cele pe teren): luni 08:30–13:30.
        $monday = StaffSchedule::where('staff_member_id', $doctor->id)->where('weekday', 1)->firstOrFail();
        $this->assertSame(['08:30', '13:30'], [substr($monday->start_time, 0, 5), substr($monday->end_time, 0, 5)]);
        $psy = StaffMember::where('last_name', 'Godan')->firstOrFail();
        $this->assertSame('psiholog', $psy->professional_title);
        $this->assertSame(['psihologie'], $psy->specialties->pluck('slug')->all());

        // Lista „Medic” din formularul de programare (FormBlock) folosește personalul afișat pe site.
        $options = StaffMember::onSite()->get()->map(fn ($s) => trim($s->display_name.' - '.$s->professional_title))->all();
        $this->assertContains('dr. Tovissi Gabriella - medic de familie', $options);
        $this->assertContains('Godan Ioana - psiholog', $options);

        $again = SancraiuStaff::run(app(PageService::class));
        $this->assertSame(['pages' => [], 'skipped' => [], 'staff' => [], 'schedules' => 0], $again);
        $this->assertSame(1, StaffMember::where('last_name', 'Tovissi')->count());
    }

    public function test_new_people_in_the_team_grid_never_get_someone_elses_photo(): void
    {
        SancraiuStaff::run(app(PageService::class));
        $card = fn (string $name, int $row) => '<div class="o_grid_item" style="grid-area: '.$row.' / 1 / '.($row + 5).' / 7;">'
            .'<img src="/media/import/foto-'.md5($name).'.webp" alt=""><h4><strong>'.$name.'</strong></h4><h5>titlu</h5></div>';
        $names = ['dr. Cristina Pop', 'dr. Kinga Fülöp', 'dr. Székely-Varga Margit', 'dr. Moldovan Kitti', 'dr. Voicu Maria'];
        $html = '<section class="s_company_team"><div class="container"><div class="row o_grid_mode">'
            .implode('', array_map($card, $names, [1, 7, 13, 19, 25])).'</div></div></section>';
        TeamBlock::flushCache();
        $out = TeamBlock::render($html, 'all');
        $this->assertMatchesRegularExpression('#<img src="'.preg_quote(TeamBlock::NO_PHOTO, '#').'" alt="dr. Tovissi Gabriella"#', $out);
        $this->assertMatchesRegularExpression('#<img src="'.preg_quote(TeamBlock::NO_PHOTO, '#').'" alt="Godan Ioana"#', $out);
        // Fotografiile medicilor existenți rămân la ei, câte una.
        $this->assertSame(1, substr_count($out, 'foto-'.md5('dr. Voicu Maria')));
        $this->assertFileExists(public_path(ltrim(TeamBlock::NO_PHOTO, '/')));
    }

    public function test_existing_card_typed_by_the_clinic_is_corrected_not_duplicated(): void
    {
        $member = StaffMember::create(['kind' => 'medic', 'honorific' => 'dr.', 'first_name' => 'Gabriela', 'last_name' => 'Tovissi',
            'display_name' => 'Dr. Tovissi Gabriela', 'professional_title' => 'titlu din panou', 'is_active' => true, 'show_on_site' => false]);
        SancraiuStaff::run(app(PageService::class));
        $member->refresh();
        $this->assertSame(['Gabriella', 'Dr. Tovissi Gabriella', 'titlu din panou', false], [$member->first_name, $member->display_name, $member->professional_title, $member->show_on_site]);
        $this->assertSame(1, StaffMember::where('last_name', 'Tovissi')->count());
    }
}
