<?php

namespace App\Modules\Updates\Channel;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/**
 * Canalul de actualizări: pachetele semnate publicate ca „release” pe GitHub (construite și semnate de workflow-ul
 * `.github/workflows/release.yml`). Panoul vede versiunea nouă și o instalează cu un clic.
 *
 * Canalul doar transportă pachetul: încrederea vine din semnătura Ed25519 verificată la instalare (PackageInspector),
 * cu cheile din config/update-keys. Un pachet nesemnat sau modificat este respins oricum.
 */
class UpdateChannel
{
    private const CACHE_KEY = 'updates.channel.latest';

    /** Gazdele de la care se acceptă descărcarea (API-ul GitHub și redirecționarea lui spre stocarea fișierelor). */
    private const HOSTS = ['api.github.com', 'github.com', 'objects.githubusercontent.com', 'release-assets.githubusercontent.com'];

    public function enabled(): bool
    {
        return (bool) config('updates.channel.enabled') && $this->repository() !== '';
    }

    public function repository(): string
    {
        $repo = trim((string) config('updates.channel.repository'));

        return preg_match('#^[\w.-]+/[\w.-]+$#', $repo) ? $repo : '';
    }

    /**
     * Cea mai nouă versiune publicată, mai mare decât $current; null dacă nu există.
     *
     * @return array{version: string, notes: string, asset_id: int, asset_name: string, size: int, published_at: ?string, url: ?string}|null
     */
    public function latest(string $current, bool $refresh = false): ?array
    {
        if (! $this->enabled()) {
            return null;
        }
        if ($refresh) {
            Cache::forget(self::CACHE_KEY);
        }
        $releases = Cache::remember(self::CACHE_KEY, now()->addHour(), fn () => $this->fetch());
        $best = null;
        foreach ($releases as $r) {
            if (version_compare($r['version'], $current, '>') && (! $best || version_compare($r['version'], $best['version'], '>'))) {
                $best = $r;
            }
        }

        return $best;
    }

    /** Când s-a verificat ultima dată și dacă a fost o eroare. */
    public function status(): array
    {
        return Cache::get(self::CACHE_KEY.'.status', ['checked_at' => null, 'error' => null]);
    }

    /** @return list<array<string, mixed>> */
    private function fetch(): array
    {
        try {
            $response = $this->http()->get('https://api.github.com/repos/'.$this->repository().'/releases', ['per_page' => 15]);
            if (! $response->successful()) {
                throw new RuntimeException('GitHub a răspuns cu codul '.$response->status().'.');
            }
            $out = [];
            foreach ((array) $response->json() as $release) {
                if (! is_array($release) || ! empty($release['draft']) || ! empty($release['prerelease'])) {
                    continue;
                }
                if (! preg_match('/^v?(\d+\.\d+\.\d+)$/', (string) ($release['tag_name'] ?? ''), $m)) {
                    continue;
                }
                $name = 'sevalia-'.$m[1].'-update.zip';
                foreach ((array) ($release['assets'] ?? []) as $asset) {
                    if (($asset['name'] ?? null) === $name && is_int($asset['id'] ?? null)) {
                        $out[] = [
                            'version' => $m[1], 'notes' => mb_substr((string) ($release['body'] ?? ''), 0, 8000),
                            'asset_id' => $asset['id'], 'asset_name' => $name, 'size' => (int) ($asset['size'] ?? 0),
                            'published_at' => $release['published_at'] ?? null, 'url' => $release['html_url'] ?? null,
                        ];
                    }
                }
            }
            Cache::put(self::CACHE_KEY.'.status', ['checked_at' => now()->toIso8601String(), 'error' => null], now()->addDays(7));

            return $out;
        } catch (Throwable $e) {
            Cache::put(self::CACHE_KEY.'.status', ['checked_at' => now()->toIso8601String(), 'error' => $e->getMessage()], now()->addDays(7));

            return [];
        }
    }

    /** Descarcă pachetul într-un fișier temporar din $dir și întoarce calea lui. */
    public function download(array $release, string $dir): string
    {
        $max = (int) config('updates.limits.max_package_bytes');
        if ($release['size'] > $max) {
            throw new RuntimeException('Pachetul depășește dimensiunea maximă acceptată.');
        }
        if (! is_dir($dir) && ! mkdir($dir, 0750, true) && ! is_dir($dir)) {
            throw new RuntimeException('Nu pot crea directorul pentru descărcare.');
        }
        $path = $dir.'/'.bin2hex(random_bytes(8)).'.zip';
        $hosts = self::HOSTS;
        try {
            $response = $this->http(300)
                ->withHeaders(['Accept' => 'application/octet-stream'])
                ->withOptions([
                    'sink' => $path,
                    'allow_redirects' => [
                        'max' => 5, 'protocols' => ['https'],
                        'on_redirect' => function ($request, $response, $uri) use ($hosts) {
                            if (! in_array(strtolower($uri->getHost()), $hosts, true)) {
                                throw new RuntimeException('Redirecționare spre o gazdă neașteptată: '.$uri->getHost());
                            }
                        },
                    ],
                ])
                ->get('https://api.github.com/repos/'.$this->repository().'/releases/assets/'.$release['asset_id']);
            if (! $response->successful()) {
                throw new RuntimeException('Descărcarea a eșuat (cod '.$response->status().').');
            }
            if (filesize($path) > $max || ($release['size'] > 0 && filesize($path) !== $release['size'])) {
                throw new RuntimeException('Pachetul descărcat are altă dimensiune decât cea anunțată.');
            }
        } catch (Throwable $e) {
            @unlink($path);
            throw $e instanceof RuntimeException ? $e : new RuntimeException('Descărcarea a eșuat: '.$e->getMessage(), 0, $e);
        }

        return $path;
    }

    private function http(int $timeout = 15)
    {
        $request = Http::timeout($timeout)->connectTimeout(10)
            ->withHeaders(['User-Agent' => 'sevalia-updater', 'X-GitHub-Api-Version' => '2022-11-28'])
            ->accept('application/vnd.github+json');
        // Opțional, pentru un depozit privat: token doar de citire (nu se afișează și nu se scrie în jurnale).
        if ($token = (string) config('updates.channel.token')) {
            $request = $request->withToken($token);
        }

        return $request;
    }
}
