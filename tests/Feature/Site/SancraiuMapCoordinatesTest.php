<?php

namespace Tests\Feature\Site;

use App\Modules\Clinic\Models\Location;
use App\Modules\Cms\Models\Page;
use App\Modules\Cms\Services\PageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Migrarea 2026_02_28: harta Sâncraiu de Mureș trece pe coordonatele clădirii de la giratoriu. */
class SancraiuMapCoordinatesTest extends TestCase
{
    use RefreshDatabase;

    private const OLD = 'Strada Principală 98, 547525 Sâncraiu de Mureș, județul Mureș, România';

    private function migration(): object
    {
        return require database_path('migrations/2026_02_28_000001_sancraiu_harta_coordonate.php');
    }

    private function location(string $query): Location
    {
        return Location::create(['name' => 'Sâncraiu', 'slug' => 'sancraiu-de-mures', 'address' => 'x', 'city' => 'Sâncraiu de Mureș', 'map_query' => $query, 'is_active' => true, 'sort' => 9]);
    }

    public function test_automatic_address_and_published_pages_move_to_the_coordinates(): void
    {
        $loc = $this->location(self::OLD);
        $service = app(PageService::class);
        $page = Page::create(['path' => '/locatii', 'title' => 'Locații', 'kind' => Page::KIND_PAGE]);
        $html = '<p><a href="https://maps.google.com/maps?q='.rawurlencode(self::OLD).'" target="_blank">Deschide în Google Maps</a></p>';
        $v = $service->saveVersion($page, [['uid' => 'b', 'type' => 'html', 'label' => 'T', 'hidden' => false, 'html' => $html]], [], [], null, null);
        $service->publish($page->fresh(), $v, null);

        $this->migration()->up();

        $this->assertSame('46.5510076, 24.526374', $loc->fresh()->map_query);
        $out = $page->fresh()->publishedVersion->blocks[0]['html'];
        $this->assertStringContainsString('<a data-location="sancraiu-de-mures" href="https://maps.google.com/maps?q='.rawurlencode('46.5510076, 24.526374').'"', $out);
        $this->assertStringNotContainsString('547525', $out);
    }

    public function test_address_written_by_the_clinic_is_kept(): void
    {
        $loc = $this->location('46.55, 24.52');

        $this->migration()->up();

        $this->assertSame('46.55, 24.52', $loc->fresh()->map_query);
    }
}
