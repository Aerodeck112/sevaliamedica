<?php

namespace App\Modules\Site\Services\Hub;

use App\Modules\Clinic\Models\Location;
use App\Modules\Clinic\Models\Specialty;
use App\Modules\Cms\Models\Page;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Datele inițiale ale rețelei Sevalia (hub-ul din județul Mureș), cerut de clinică la 2026-12-07:
 * specialitățile fiecărei locații — exact cum apar pe pagina /locatii și pe paginile locațiilor —, pagina fiecărei
 * locații și specialități, coordonatele pentru harta județului.
 *
 * Coordonate: Sâncraiu de Mureș — clădirea de la nr. 98 (OpenStreetMap); Unirii — str. Constandin Hagi Stoian;
 * Maurer — str. Ion Heliade Rădulescu (aproximativ, strada; numărul exact e încă de confirmat); Band — centrul
 * localității (strada Păcii nu are numere în OpenStreetMap). Pentru harta județului și distanțele „în linie dreaptă”
 * precizia aceasta ajunge; se pot corecta oricând din Administrare → Locații.
 *
 * Idempotent: completează doar câmpurile goale și nu șterge legături puse din panou.
 * Clasă nouă, încărcată din versiunea care se instalează (migrarea rulează cu codul vechi).
 */
final class HubSetup
{
    /** slug locație => [lat, lon, pagina, rezumat, specialități] */
    public const LOCATIONS = [
        'cartier-unirii' => [46.570300, 24.543500, '/locatii#unirii', 'Reumatologie, reabilitare medicală, medicină internă, recuperare și fizioterapie',
            ['reumatologie', 'reabilitare-medicala', 'medicina-interna']],
        'cartier-maurer' => [46.535500, 24.542000, '/sevalia-cabinet-maurer-mures', 'Pediatrie, cardiologie pediatrică, neurologie, psihiatrie',
            ['pediatrie', 'cardiologie-pediatrica', 'neurologie', 'psihiatrie']],
        'band' => [46.579350, 24.373940, '/medicina-de-familie-band-mures', 'Medicină de familie, centru de permanență',
            ['medicina-de-familie']],
        'sancraiu-de-mures' => [46.551008, 24.526374, '/medicina-de-familie-sancraiu-de-mures', 'Medicină de familie, psihologie',
            ['medicina-de-familie', 'psihologie']],
    ];

    /** slug specialitate => pagina existentă pe site */
    public const SPECIALTY_PAGES = [
        'reumatologie' => '/reumatologie',
        'reabilitare-medicala' => '/reabilitare-medicala-mures',
        'medicina-interna' => '/medicina-interna-consultatii-tirgu-mures',
        'pediatrie' => '/pediatrie',
        'cardiologie-pediatrica' => '/sevalia-cabinet-maurer-mures',
        'neurologie' => '/neurologie',
        'psihiatrie' => '/psihiatrie',
        'psihologie' => '/medicina-de-familie-sancraiu-de-mures',
    ];

    /** @return array{locations: int, specialties: int, links: int} */
    public static function run(): array
    {
        $result = ['locations' => 0, 'specialties' => 0, 'links' => 0];
        if (! Schema::hasColumn('locations', 'latitude') || ! Schema::hasTable('location_specialty')) {
            return $result;
        }
        $published = fn (string $path) => Page::where('path', strtok($path, '#'))->whereNotNull('published_version_id')->exists();

        foreach (self::SPECIALTY_PAGES as $slug => $path) {
            $specialty = Specialty::where('slug', $slug)->first();
            if ($specialty && ! $specialty->site_path && $published($path)) {
                $specialty->forceFill(['site_path' => $path])->save();
                $result['specialties']++;
            }
        }

        foreach (self::LOCATIONS as $slug => [$lat, $lon, $path, $summary, $specialties]) {
            $location = Location::where('slug', $slug)->first();
            if (! $location) {
                continue;
            }
            $fill = [];
            if ($location->latitude === null || $location->longitude === null) {
                $fill += ['latitude' => $lat, 'longitude' => $lon];
            }
            if (! $location->site_path && $published($path)) {
                $fill['site_path'] = $path;
            }
            if (! $location->site_summary) {
                $fill['site_summary'] = $summary;
            }
            if ($fill) {
                $location->forceFill($fill)->save();
                $result['locations']++;
            }
            // Legăturile se pun o singură dată: dacă locația are deja specialități (din panou), rămân cum sunt.
            if (! DB::table('location_specialty')->where('location_id', $location->id)->exists()) {
                foreach (Specialty::whereIn('slug', $specialties)->pluck('id') as $id) {
                    DB::table('location_specialty')->insert(['location_id' => $location->id, 'specialty_id' => $id]);
                    $result['links']++;
                }
            }
        }

        return $result;
    }
}
