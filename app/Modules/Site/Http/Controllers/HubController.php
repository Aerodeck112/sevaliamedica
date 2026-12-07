<?php

namespace App\Modules\Site\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Clinic\Models\Specialty;
use App\Modules\Cms\Models\Page;
use App\Modules\Site\Services\Hub\MuresArea;
use App\Modules\Site\Services\SiteView;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sevalia Hub: rețeaua de locații din județul Mureș.
 *  - /zona-mures — harta interactivă a județului, locațiile și toate localitățile;
 *  - /zona-mures/{unitate} — câte o pagină pentru fiecare municipiu, oraș și comună, cu satele ei și distanța până la
 *    fiecare locație Sevalia (date reale, diferite de la o pagină la alta, nu text copiat);
 *  - /specialitati — specialitățile și locațiile în care se fac.
 * Paginile sunt publice, fără sesiune și fără date personale.
 */
class HubController extends Controller
{
    public function __construct(private readonly MuresArea $area, private readonly SiteView $view) {}

    public function index(Request $request): Response
    {
        $uats = $this->area->uats();
        $network = $this->area->network();
        $groups = ['Municipii și orașe' => [], 'Comune' => []];
        foreach ($uats as $u) {
            $nearest = $this->area->byDistance($u['lat'], $u['lon'])[0] ?? null;
            $groups[$u['type'] === 'comună' ? 'Comune' : 'Municipii și orașe'][] = $u + ['nearest' => $nearest];
        }
        $places = array_sum(array_map(fn ($u) => count($u['villages']), $uats));
        $names = implode(', ', array_map(fn ($l) => $l['short'], $network));

        return $this->respond($request, 'site::hub.index', [
            'network' => $network,
            'groups' => $groups,
            'uatCount' => count($uats),
            'placeCount' => $places,
            'mapUrl' => $this->mapUrl(),
            'jsonLd' => $this->graph([['Sevalia în județul Mureș', '/zona-mures']], $this->organization()),
        ], [
            'title' => 'Sevalia în județul Mureș: locații și toate localitățile',
            'description' => self::fit('Rețeaua Sevalia din județul Mureș: '.$names.'. Alegeți localitatea și vedeți locația cea mai apropiată și specialitățile.'),
        ]);
    }

    public function uat(Request $request, string $slug): Response
    {
        $uat = $this->area->uat($slug);
        abort_if($uat === null, 404);
        $byDistance = $this->area->byDistance($uat['lat'], $uat['lon']);
        abort_if($byDistance === [], 404);
        $nearest = $byDistance[0];
        $family = collect($byDistance)->first(fn ($l) => in_array('medicina-de-familie', array_column($l['specialties'], 'slug'), true));
        $villages = array_map(function ($v) {
            $near = $this->area->byDistance($v['lat'], $v['lon'])[0];

            return $v + ['nearest' => $near, 'anchor' => Str::slug($v['name'])];
        }, $uat['villages']);
        $others = array_values(array_filter(array_column($uat['villages'], 'name'), fn ($n) => $n !== $uat['name']));

        $title = $uat['name'].': medic de familie și specialiști | Sevalia';
        if (mb_strlen($title) > 65) {
            $title = $uat['name'].': servicii medicale | Sevalia';
        }
        $description = 'Pacienți din '.$uat['name'].($others ? ' și '.self::list(array_slice($others, 0, 3)).(count($others) > 3 ? ' etc.' : '') : '')
            .': cea mai apropiată locație Sevalia este '.$nearest['short'].' ('.MuresArea::kmLabel($nearest['km']).' în linie dreaptă).';

        return $this->respond($request, 'site::hub.uat', [
            'uat' => $uat,
            'typeLabel' => MuresArea::typeLabel($uat),
            'byDistance' => $byDistance,
            'nearest' => $nearest,
            'family' => $family,
            'specialists' => $this->area->nearestBySpecialty($uat['lat'], $uat['lon']),
            'villages' => $villages,
            'neighbours' => $this->area->neighbours($uat),
            'network' => $this->area->network(),
            'mapUrl' => $this->mapUrl(),
            'jsonLd' => $this->graph([['Sevalia în județul Mureș', '/zona-mures'], [$uat['name'], '/zona-mures/'.$uat['slug']]], [
                '@type' => 'AdministrativeArea',
                'name' => Str::ucfirst(MuresArea::typeLabel($uat)).' '.$uat['name'],
                'geo' => ['@type' => 'GeoCoordinates', 'latitude' => $uat['lat'], 'longitude' => $uat['lon']],
                'containedInPlace' => ['@type' => 'AdministrativeArea', 'name' => 'Județul Mureș'],
                'containsPlace' => array_map(fn ($v) => ['@type' => 'Place', 'name' => $v['name']], $uat['villages']),
            ]),
        ], [
            'title' => $title,
            'description' => self::fit($description),
        ]);
    }

    public function specialties(Request $request): Response
    {
        $items = [];
        foreach (Specialty::active()->with(['locations' => fn ($q) => $q->where('is_active', true)])->get() as $s) {
            $locations = $s->locations;
            if ($locations->isEmpty()) {
                continue;
            }
            $page = $s->site_path ? Page::where('path', strtok($s->site_path, '#'))->with('publishedVersion')->first() : null;
            $items[] = [
                'slug' => $s->slug,
                'name' => $s->name,
                'url' => $page?->published_version_id ? $s->site_path : null,
                // Textul vine din descrierea paginii specialității (scrisă de clinică), nu este inventat.
                'text' => $page?->publishedVersion?->seo['description'] ?? null,
                'locations' => $locations->map(fn ($l) => ['name' => MuresArea::shortName($l), 'address' => $l->address, 'phone' => $l->phone, 'url' => $l->site_path])->all(),
            ];
        }

        return $this->respond($request, 'site::hub.specialties', [
            'items' => $items,
            'network' => $this->area->network(),
            'jsonLd' => $this->graph([['Specialități', '/specialitati']], $this->organization()),
        ], [
            'title' => 'Specialități medicale Sevalia în județul Mureș',
            'description' => self::fit('Specialitățile Sevalia și locațiile în care se fac: '.implode(', ', array_map(fn ($i) => mb_strtolower($i['name']), $items)).'.'),
        ]);
    }

    /** Datele hărții interactive. Adresa conține versiunea, deci poate fi păstrată în cache. */
    public function map(): JsonResponse
    {
        return response()->json($this->area->mapPayload(), 200, ['Cache-Control' => 'public, max-age=86400'], JSON_UNESCAPED_UNICODE);
    }

    /** Căutarea fără JavaScript: „Berghia” → pagina comunei Pănet, la satul respectiv. */
    public function search(Request $request): Response
    {
        $q = Str::slug(mb_substr((string) $request->query('localitate', ''), 0, 80));
        if ($q !== '') {
            foreach ($this->area->uats() as $uat) {
                foreach ($uat['villages'] as $v) {
                    if (Str::slug($v['name']) === $q) {
                        return redirect('/zona-mures/'.$uat['slug'].($v['name'] === $uat['name'] ? '' : '#'.$q), 303);
                    }
                }
                if ($uat['slug'] === $q) {
                    return redirect('/zona-mures/'.$uat['slug'], 303);
                }
            }
        }

        return redirect('/zona-mures?negasit=1#cauta', 303);
    }

    private function respond(Request $request, string $view, array $data, array $seo): Response
    {
        $base = rtrim((string) config('sevalia.site.canonical_host', config('app.url')), '/');
        $seo += ['og_image' => $base.'/images/hub/sevalia-judetul-mures.jpg'];
        $html = $this->view->standalone($view, $data + ['attribution' => MuresArea::ATTRIBUTION], $request, $seo)->render();
        $response = response($html);
        if ($request->query() !== []) {
            $response->headers->set('X-Robots-Tag', 'noindex, follow');
        }

        return $response;
    }

    private function mapUrl(): string
    {
        return '/zona-mures/harta.json?v='.$this->area->mapVersion();
    }

    /** @param list<array{0: string, 1: string}> $crumbs */
    private function graph(array $crumbs, ?array $main): array
    {
        $base = rtrim((string) config('sevalia.site.canonical_host', config('app.url')), '/');
        $items = [['@type' => 'ListItem', 'position' => 1, 'name' => 'Acasă', 'item' => $base.'/']];
        foreach ($crumbs as $i => [$name, $path]) {
            $items[] = ['@type' => 'ListItem', 'position' => $i + 2, 'name' => $name, 'item' => $base.$path];
        }

        return ['@context' => 'https://schema.org', '@graph' => array_values(array_filter([['@type' => 'BreadcrumbList', 'itemListElement' => $items], $main]))];
    }

    /** Organizația și locațiile ei, doar din datele confirmate (Administrare → Locații). */
    private function organization(): array
    {
        $base = rtrim((string) config('sevalia.site.canonical_host', config('app.url')), '/');

        return [
            '@type' => 'MedicalOrganization',
            'name' => 'Sevalia Medica',
            'url' => $base.'/',
            'areaServed' => ['@type' => 'AdministrativeArea', 'name' => 'Județul Mureș'],
            'department' => array_map(fn ($l) => array_filter([
                '@type' => 'MedicalClinic',
                'name' => 'Sevalia '.$l['short'],
                'url' => $l['url'] ? $base.$l['url'] : null,
                'telephone' => $l['phone'],
                'address' => array_filter(['@type' => 'PostalAddress', 'streetAddress' => $l['address'], 'addressLocality' => $l['city'], 'addressRegion' => 'Mureș', 'addressCountry' => 'RO']),
                'geo' => ['@type' => 'GeoCoordinates', 'latitude' => $l['lat'], 'longitude' => $l['lon']],
                'description' => $l['summary'],
            ]), $this->area->network()),
        ];
    }

    /** Lista cu „și”: „A, B și C”. */
    public static function list(array $items): string
    {
        if (count($items) < 2) {
            return (string) ($items[0] ?? '');
        }
        $last = array_pop($items);

        return implode(', ', $items).' și '.$last;
    }

    /** Descrierea între 70 și 160 de caractere: scurtată la limită de cuvânt. */
    public static function fit(string $text, int $max = 158): string
    {
        $text = trim(preg_replace('/\s+/u', ' ', $text));
        if (mb_strlen($text) <= $max) {
            return $text;
        }
        $cut = mb_substr($text, 0, $max - 1);

        return rtrim(mb_substr($cut, 0, mb_strrpos($cut, ' ') ?: $max - 1), ' ,;:–-').'…';
    }
}
