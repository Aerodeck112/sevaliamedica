<?php

namespace App\Modules\Site\Services;

use App\Core\Settings\Settings;
use Carbon\CarbonImmutable;

/**
 * Anunțul de pe site (fereastră afișată o singură dată fiecărui vizitator), ex. deschiderea unei locații noi.
 * Se configurează din Site → Setări site → „Anunț pe site”. Când este activ, înlocuiește fereastra de anunț moștenită
 * de pe siteul vechi (nu apar două ferestre).
 */
final class Announcement
{
    public const SETTING = 'site.announcement';

    public function __construct(private readonly Settings $settings) {}

    /** @return array{id: string, title: string, text: string, link: ?string, button: string, until: ?string, active: bool} */
    public function config(): array
    {
        $a = (array) $this->settings->get(self::SETTING, []);

        return [
            'active' => (bool) ($a['active'] ?? false),
            'title' => (string) ($a['title'] ?? ''),
            'text' => (string) ($a['text'] ?? ''),
            'link' => ($a['link'] ?? '') !== '' ? (string) $a['link'] : null,
            'button' => (string) ($a['button'] ?? 'Află mai multe'),
            'until' => ($a['until'] ?? '') !== '' ? (string) $a['until'] : null,
            // Un anunț nou (alt titlu) se arată din nou și celor care l-au închis pe cel vechi.
            'id' => substr(sha1(($a['title'] ?? '').'|'.($a['text'] ?? '')), 0, 10),
        ];
    }

    /** Anunțul de afișat acum (activ, completat, neexpirat), sau null. */
    public function current(string $path): ?array
    {
        $a = $this->config();
        if (! $a['active'] || $a['title'] === '') {
            return null;
        }
        if ($a['until'] && CarbonImmutable::parse($a['until'], config('app.timezone'))->endOfDay()->isPast()) {
            return null;
        }
        // Nu pe pagina anunțată și nici pe paginile de formular / confirmare.
        if (($a['link'] && rtrim($a['link'], '/') === rtrim($path, '/')) || in_array($path, ['/programare-online', '/contactus-thank-you'], true)) {
            return null;
        }

        return $a;
    }

    public function save(array $data): void
    {
        $this->settings->set(self::SETTING, [
            'active' => (bool) ($data['active'] ?? false),
            'title' => trim(strip_tags((string) ($data['title'] ?? ''))),
            'text' => trim(strip_tags((string) ($data['text'] ?? ''))),
            'link' => trim((string) ($data['link'] ?? '')),
            'button' => trim(strip_tags((string) ($data['button'] ?? ''))) ?: 'Află mai multe',
            'until' => (string) ($data['until'] ?? ''),
        ]);
    }
}
