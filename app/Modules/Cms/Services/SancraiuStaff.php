<?php

namespace App\Modules\Cms\Services;

use App\Modules\Clinic\Models\Location;
use App\Modules\Clinic\Models\Specialty;
use App\Modules\Clinic\Models\StaffMember;
use App\Modules\Cms\Models\Page;
use App\Modules\Scheduling\Models\StaffSchedule;
use App\Modules\Site\Services\PageCache;
use Illuminate\Support\Facades\Schema;

/**
 * Sâncraiu de Mureș (cerut de clinică la 2026-12-09):
 *  1. numele corect al medicului de familie este „Gabriella” (cu doi „l”) — se corectează în paginile publicate
 *     și în fișa de personal;
 *  2. medicul de familie și psihologul apar în Clinică → Personal, legați de locația Sâncraiu, ca să fie în lista
 *     „Medic” a formularului de programare de pe site, în programarea online și în calendarul recepției. Programul
 *     de lucru este cel de cabinet confirmat de clinică (SancraiuPage::SCHEDULE); orele „pe teren” nu se oferă la
 *     programare.
 *
 * Idempotent: o fișă existentă (după nume de familie) nu se dublează și nu i se schimbă altceva decât grafia
 * prenumelui; programul se adaugă doar unei persoane fără niciun program la această locație. Paginile cu ciornă
 * nepublicată nu se ating.
 */
final class SancraiuStaff
{
    public const NOTE = 'Sâncraiu de Mureș: numele corect al medicului de familie (Gabriella)';

    private const WRONG = '/Tovissi Gabriela(?!l)/u';

    private const RIGHT = 'Tovissi Gabriella';

    /** @return array{pages: list<string>, skipped: list<string>, staff: list<string>, schedules: int} */
    public static function run(PageService $pages): array
    {
        $result = ['pages' => [], 'skipped' => [], 'staff' => [], 'schedules' => 0];
        self::fixPages($pages, $result);
        if (Schema::hasTable('staff_members') && ($location = Location::where('slug', 'sancraiu-de-mures')->first())) {
            self::staff($location, $result);
        }
        PageCache::flush();

        return $result;
    }

    private static function fixPages(PageService $pages, array &$result): void
    {
        foreach (Page::whereNotNull('published_version_id')->with('publishedVersion')->get() as $page) {
            $version = $page->publishedVersion;
            $blocksJson = json_encode($version->blocks, JSON_UNESCAPED_UNICODE);
            $seoJson = json_encode($version->seo, JSON_UNESCAPED_UNICODE);
            if (! preg_match(self::WRONG, $blocksJson.$seoJson)) {
                continue;
            }
            if ($page->current_version_id !== $page->published_version_id) {
                $result['skipped'][] = $page->path;

                continue;
            }
            $blocks = $version->blocks;
            foreach ($blocks as $i => $b) {
                if (isset($b['html'])) {
                    $blocks[$i]['html'] = preg_replace(self::WRONG, self::RIGHT, (string) $b['html']);
                }
            }
            $seo = array_map(fn ($v) => is_string($v) ? preg_replace(self::WRONG, self::RIGHT, $v) : $v, (array) $version->seo);
            $saved = $pages->saveVersion($page, $blocks, $seo, (array) $version->settings, null, null, self::NOTE);
            $pages->publish($page->fresh(), $saved, null);
            $result['pages'][] = $page->path;
        }
    }

    private static function staff(Location $location, array &$result): void
    {
        $people = [
            'doctor' => ['last' => 'Tovissi', 'first' => 'Gabriella', 'honorific' => 'dr.', 'display' => 'dr. Tovissi Gabriella',
                'kind' => 'medic', 'title' => 'medic de familie', 'specialty' => 'medicina-de-familie'],
            'psychologist' => ['last' => 'Godan', 'first' => 'Ioana', 'honorific' => null, 'display' => 'Godan Ioana',
                'kind' => 'altul', 'title' => 'psiholog', 'specialty' => 'psihologie'],
        ];
        foreach ($people as $key => $p) {
            $member = StaffMember::where('last_name', $p['last'])->first()
                ?? StaffMember::where('display_name', 'like', '%'.$p['last'].'%')->first();
            if (! $member) {
                $member = StaffMember::create([
                    'kind' => $p['kind'], 'honorific' => $p['honorific'], 'first_name' => $p['first'], 'last_name' => $p['last'],
                    'display_name' => $p['display'], 'professional_title' => $p['title'], 'is_active' => true,
                    'show_on_site' => true, 'site_sort' => (int) StaffMember::max('site_sort') + 1,
                ]);
                $result['staff'][] = $p['display'];
            } else {
                // Doar grafia prenumelui; restul fișei rămâne cum a completat-o clinica.
                $fixed = [
                    'first_name' => preg_replace('/^Gabriela$/u', 'Gabriella', (string) $member->first_name),
                    'display_name' => preg_replace(self::WRONG, self::RIGHT, (string) $member->display_name),
                ];
                $member->forceFill($fixed)->isDirty() && $member->save();
            }
            if ($specialty = Specialty::where('slug', $p['specialty'])->first()) {
                $member->specialties()->syncWithoutDetaching([$specialty->id]);
            }
            $member->locations()->syncWithoutDetaching([$location->id]);

            if (Schema::hasTable('staff_schedules') && ! StaffSchedule::where('staff_member_id', $member->id)->where('location_id', $location->id)->exists()) {
                foreach (SancraiuPage::SCHEDULE[$key]['days'] as $day => $hours) {
                    $cabinet = is_array($hours) ? $hours[0] : $hours;
                    [$from, $to] = array_map('trim', explode('–', $cabinet));
                    StaffSchedule::create([
                        'staff_member_id' => $member->id, 'location_id' => $location->id, 'weekday' => self::weekday($day),
                        'start_time' => $from, 'end_time' => $to, 'breaks' => null, 'valid_from' => now()->toDateString(),
                    ]);
                    $result['schedules']++;
                }
            }
        }
    }

    private static function weekday(string $day): int
    {
        return ['Luni' => 1, 'Marți' => 2, 'Miercuri' => 3, 'Joi' => 4, 'Vineri' => 5, 'Sâmbătă' => 6, 'Duminică' => 7][$day];
    }
}
