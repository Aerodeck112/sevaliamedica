<?php

namespace Tests\Feature\Marketing;

use App\Modules\Marketing\Services\PageAnalyzer;
use App\Modules\Marketing\Services\SeoAuditService;
use Tests\TestCase;

/**
 * Producția răspunde pe sevalia.ro (www → sevalia.ro), dar canonical-ul era www.sevalia.ro: Google primea pe fiecare
 * pagină o adresă oficială care redirecționa, iar auditul marca imaginile de pe sevalia.ro drept „site vechi” (scor 80).
 */
class CanonicalHostSeoTest extends TestCase
{
    private function html(string $canonical, string $asset): string
    {
        return '<!doctype html><html lang="ro"><head><title>Recuperare medicală Târgu Mureș | SEVALIA</title>'
            .'<meta name="description" content="'.str_repeat('Recuperare medicală în Târgu Mureș. ', 3).'">'
            .'<link rel="canonical" href="'.$canonical.'/recuperare"><meta property="og:image" content="'.$asset.'/media/a.webp"></head>'
            .'<body><main><h1>Recuperare</h1><img src="'.$asset.'/media/b.webp" alt="b"><a href="https://www.sevalia.ro/web/image/1">vechi</a></main></body></html>';
    }

    private function codes(array $issues): array
    {
        return array_column($issues, 'code');
    }

    public function test_links_to_the_site_domain_with_or_without_www_are_not_legacy(): void
    {
        config(['app.url' => 'https://sevalia.ro']);
        $analyzer = app(PageAnalyzer::class);

        $issues = $analyzer->analyze($this->html('https://sevalia.ro', 'https://sevalia.ro'), '/recuperare', 'https://sevalia.ro', 'info')['issues'];
        $legacy = array_values(array_filter($issues, fn ($i) => $i['code'] === 'legacy_reference'));
        // Doar trimiterea la o cale Odoo (/web/image) rămâne eroare.
        $this->assertCount(1, $legacy);
        $this->assertStringContainsString('/web/image/1', $legacy[0]['message']);

        $issues = $analyzer->analyze($this->html('https://www.sevalia.ro', 'https://sevalia.ro'), '/recuperare', 'https://www.sevalia.ro', 'info')['issues'];
        $this->assertSame(1, count(array_filter($this->codes($issues), fn ($c) => $c === 'legacy_reference')));
    }

    public function test_site_check_flags_canonical_host_different_from_app_url(): void
    {
        config(['app.url' => 'https://sevalia.ro', 'sevalia.site.canonical_host' => 'https://www.sevalia.ro']);
        $this->assertContains('canonical_host_mismatch', $this->codes(app(SeoAuditService::class)->siteChecks()));

        config(['sevalia.site.canonical_host' => 'https://sevalia.ro']);
        $this->assertNotContains('canonical_host_mismatch', $this->codes(app(SeoAuditService::class)->siteChecks()));
    }

    public function test_canonical_follows_app_url_when_not_set_explicitly(): void
    {
        $config = file_get_contents(config_path('sevalia.php'));
        $this->assertStringContainsString("env('SEVALIA_CANONICAL_URL') ?: env('APP_URL'", $config);
    }
}
