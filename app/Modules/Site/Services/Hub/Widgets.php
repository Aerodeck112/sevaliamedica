<?php

namespace App\Modules\Site\Services\Hub;

use App\Core\Settings\Settings;
use App\Modules\Site\Http\Controllers\PageController;

/**
 * Secțiuni dinamice care pot fi puse în orice pagină din CMS cu un bloc gol:
 *   <div data-sv-widget="harta-mures"></div> — harta interactivă a județului cu locațiile Sevalia;
 *   <div data-sv-widget="facebook"></div>    — postările paginii de Facebook (cu consimțământ).
 * Blocul se înlocuiește la afișare; în editor rămâne un simplu marcaj (fără cod executabil în conținut).
 */
final class Widgets
{
    public static function expand(string $html): string
    {
        if (! str_contains($html, 'data-sv-widget=')) {
            return $html;
        }

        return (string) preg_replace_callback('~<div\b[^>]*\bdata-sv-widget="(harta-mures|facebook)"[^>]*>\s*</div>~', function ($m) {
            return match ($m[1]) {
                'harta-mures' => self::map(),
                'facebook' => self::facebook(),
            };
        }, $html);
    }

    private static function map(): string
    {
        $area = app(MuresArea::class);
        if ($area->network() === []) {
            return '';
        }

        return view('site::hub.map', [
            'mapUrl' => '/zona-mures/harta.json?v='.$area->mapVersion(),
            'highlight' => null,
            'network' => $area->network(),
            'attribution' => MuresArea::ATTRIBUTION,
        ])->render();
    }

    private static function facebook(): string
    {
        $links = array_merge(PageController::SOCIAL_DEFAULTS, (array) app(Settings::class)->get('site.social', []));
        $url = (string) ($links['facebook'] ?? '');
        if (! str_starts_with($url, 'https://www.facebook.com/')) {
            return '';
        }

        return view('site::partials.facebook', ['url' => $url])->render();
    }
}
