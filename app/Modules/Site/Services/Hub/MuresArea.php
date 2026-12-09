<?php

namespace App\Modules\Site\Services\Hub;

use App\Modules\Clinic\Models\Location;
use Illuminate\Support\Facades\Schema;

/**
 * Județul Mureș pentru hub-ul Sevalia: unitățile administrativ-teritoriale (municipii, orașe, comune) cu satele lor,
 * din resources/data/hub/mures.json (generat din OpenStreetMap cu tools/hub/build_mures.py; © contributorii
 * OpenStreetMap, ODbL), și rețeaua de locații Sevalia (Administrare → Locații: coordonate, specialități, pagină).
 *
 * Distanțele sunt calculate în linie dreaptă între coordonate și sunt afișate ca atare („aprox. … km în linie
 * dreaptă”), nu ca distanțe rutiere.
 */
final class MuresArea
{
    public const DATA = 'resources/data/hub/mures.json';

    public const ATTRIBUTION = 'Hartă: © contributorii OpenStreetMap (ODbL).';

    private ?array $data = null;

    /** @var list<array<string, mixed>>|null */
    private ?array $network = null;

    public function data(): array
    {
        return $this->data ??= json_decode((string) file_get_contents(base_path(self::DATA)), true) ?: ['uats' => [], 'county' => '', 'projection' => []];
    }

    /** @return list<array<string, mixed>> */
    public function uats(): array
    {
        return $this->data()['uats'];
    }

    public function uat(string $slug): ?array
    {
        foreach ($this->uats() as $uat) {
            if ($uat['slug'] === $slug) {
                return $uat;
            }
        }

        return null;
    }

    /**
     * Locațiile active cu coordonate, specialități și pagină.
     *
     * @return list<array{slug: string, name: string, short: string, lat: float, lon: float, address: string, city: ?string, phone: ?string, url: ?string, summary: ?string, specialties: list<array{slug: string, name: string, url: ?string}>}>
     */
    public function network(): array
    {
        if ($this->network !== null) {
            return $this->network;
        }
        if (! Schema::hasColumn('locations', 'latitude')) {
            return $this->network = [];
        }
        $list = [];
        $photos = Schema::hasColumn('locations', 'photo_media_id');
        foreach (Location::active()->with($photos ? ['specialties', 'photo'] : ['specialties'])->get() as $loc) {
            if (! $loc->hasCoordinates()) {
                continue;
            }
            $list[] = [
                'slug' => $loc->slug,
                'name' => $loc->name,
                'short' => self::shortName($loc),
                'lat' => (float) $loc->latitude,
                'lon' => (float) $loc->longitude,
                'address' => trim($loc->address.($loc->city && ! str_contains((string) $loc->address, $loc->city) ? ', '.$loc->city : '')),
                'city' => $loc->city,
                'phone' => $loc->phone,
                'url' => $loc->site_path,
                'summary' => $loc->site_summary,
                'specialties' => $loc->specialties->where('is_active', true)->map(fn ($s) => ['slug' => $s->slug, 'name' => $s->name, 'url' => $s->site_path])->values()->all(),
                'photo' => $photos && $loc->photo && $loc->photo->isImage() ? $loc->photo->bestUrl(640) : null,
            ];
        }

        return $this->network = $list;
    }

    /** Numele scurt al locației pentru texte: „Târgu Mureș – cartier Unirii”, „Band”, „Sâncraiu de Mureș”. */
    public static function shortName(Location $loc): string
    {
        if (preg_match('/cartier\s+(\p{L}+)/iu', $loc->name, $m)) {
            return ($loc->city ?: 'Târgu Mureș').' – cartier '.mb_convert_case(mb_strtolower($m[1]), MB_CASE_TITLE);
        }

        return $loc->city ?: $loc->name;
    }

    /** Distanța în linie dreaptă, în km (formula haversine). */
    public static function km(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $r = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;

        return 2 * $r * asin(min(1, sqrt($a)));
    }

    /** Locațiile ordonate după distanța față de un punct. @return list<array<string, mixed>> */
    public function byDistance(float $lat, float $lon): array
    {
        $list = array_map(fn ($l) => $l + ['km' => self::km($lat, $lon, $l['lat'], $l['lon'])], $this->network());
        usort($list, fn ($a, $b) => $a['km'] <=> $b['km']);

        return $list;
    }

    /**
     * Pentru fiecare specialitate din rețea, cea mai apropiată locație care o oferă.
     *
     * @return array<string, array{specialty: array, location: array}>
     */
    public function nearestBySpecialty(float $lat, float $lon): array
    {
        $out = [];
        foreach ($this->byDistance($lat, $lon) as $loc) {
            foreach ($loc['specialties'] as $s) {
                $out[$s['slug']] ??= ['specialty' => $s, 'location' => $loc];
            }
        }

        return $out;
    }

    /**
     * Localitățile (unități administrative) pentru care o locație este cea mai apropiată Sevalia — dintre locațiile care
     * au specialitatea dată, dacă e dată. Ordonate după distanță; completate cu cele mai apropiate unități până la
     * minimum $min, ca lista să nu fie goală pentru o locație din oraș.
     *
     * @return list<array{slug: string, name: string, type: string, km: float, villages: int}>
     */
    public function zone(string $locationSlug, ?string $specialty = null, int $count = 12, int $min = 6): array
    {
        $location = collect($this->network())->firstWhere('slug', $locationSlug);
        if (! $location) {
            return [];
        }
        $offering = array_values(array_filter($this->network(), fn ($l) => $specialty === null || in_array($specialty, array_column($l['specialties'], 'slug'), true)));
        if ($specialty !== null && ! in_array($locationSlug, array_column($offering, 'slug'), true)) {
            $offering[] = $location;
        }
        $own = [];
        $rest = [];
        foreach ($this->uats() as $u) {
            $km = self::km($u['lat'], $u['lon'], $location['lat'], $location['lon']);
            $nearest = null;
            foreach ($offering as $l) {
                $d = self::km($u['lat'], $u['lon'], $l['lat'], $l['lon']);
                if ($nearest === null || $d < $nearest[1]) {
                    $nearest = [$l['slug'], $d];
                }
            }
            $item = ['slug' => $u['slug'], 'name' => $u['name'], 'type' => $u['type'], 'km' => $km, 'villages' => count($u['villages'])];
            if ($nearest && $nearest[0] === $locationSlug) {
                $own[] = $item;
            } else {
                $rest[] = $item;
            }
        }
        usort($own, fn ($a, $b) => $a['km'] <=> $b['km']);
        usort($rest, fn ($a, $b) => $a['km'] <=> $b['km']);
        $list = array_slice($own, 0, $count);
        if (count($list) < $min) {
            $list = array_merge($list, array_slice($rest, 0, $min - count($list)));
        }

        return $list;
    }

    /** Unitățile vecine (după distanța dintre reședințe). @return list<array<string, mixed>> */
    public function neighbours(array $uat, int $count = 6): array
    {
        $list = [];
        foreach ($this->uats() as $other) {
            if ($other['slug'] !== $uat['slug']) {
                $list[] = $other + ['km' => self::km($uat['lat'], $uat['lon'], $other['lat'], $other['lon'])];
            }
        }
        usort($list, fn ($a, $b) => $a['km'] <=> $b['km']);

        return array_slice($list, 0, $count);
    }

    /** „aprox. 12 km”, „sub 1 km”. */
    public static function kmLabel(float $km): string
    {
        if ($km < 1) {
            return 'sub 1 km';
        }

        return 'aprox. '.($km < 10 ? number_format($km, 1, ',', '') : (string) round($km)).' km';
    }

    /** Tipul unității cu articol: „comuna”, „orașul”, „municipiul”. */
    public static function typeLabel(array $uat): string
    {
        return match ($uat['type']) {
            'municipiu' => 'municipiul',
            'oraș' => 'orașul',
            default => 'comuna',
        };
    }

    /** Proiecția hărții: coordonate geografice → coordonate SVG. @return array{0: float, 1: float} */
    public function project(float $lat, float $lon): array
    {
        $p = $this->data()['projection'];

        return [round(($lon - $p['minLon']) * $p['kx'] * $p['scale'], 1), round(($p['maxLat'] - $lat) * $p['scale'], 1)];
    }

    /** Datele pentru harta interactivă (JSON, încărcat de site.js). */
    public function mapPayload(): array
    {
        $data = $this->data();
        $uats = [];
        $places = [];
        foreach ($data['uats'] as $u) {
            $uats[] = ['s' => $u['slug'], 'n' => $u['name'], 't' => $u['type'], 'd' => $u['path'], 'l' => $u['label']];
            foreach ($u['villages'] as $v) {
                $places[] = [$v['name'], $u['slug'], $v['lat'], $v['lon']];
            }
        }
        $locations = [];
        foreach ($this->network() as $l) {
            [$x, $y] = $this->project($l['lat'], $l['lon']);
            $locations[] = [
                'slug' => $l['slug'], 'name' => $l['short'], 'x' => $x, 'y' => $y, 'lat' => $l['lat'], 'lon' => $l['lon'],
                'address' => $l['address'], 'phone' => $l['phone'], 'url' => $l['url'], 'summary' => $l['summary'],
                'specialties' => array_column($l['specialties'], 'name'),
                'photo' => $l['photo'] ?? null,
            ];
        }

        return [
            'w' => $data['projection']['width'], 'h' => $data['projection']['height'],
            'p' => ['minLon' => $data['projection']['minLon'], 'maxLat' => $data['projection']['maxLat'], 'kx' => $data['projection']['kx'], 'scale' => $data['projection']['scale']],
            'county' => $data['county'], 'uats' => $uats, 'places' => $places, 'locations' => $locations,
            'attribution' => self::ATTRIBUTION,
        ];
    }

    /** Versiunea datelor hărții (pentru cache): fișierul și locațiile. */
    public function mapVersion(): string
    {
        $stamp = Schema::hasColumn('locations', 'latitude') ? (string) Location::max('updated_at') : '';

        return substr(sha1(@filemtime(base_path(self::DATA)).'|'.$stamp.'|'.count($this->network())), 0, 10);
    }
}
