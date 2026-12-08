<?php

namespace Tests\Feature\Site;

use App\Modules\Cms\Models\Page;
use App\Modules\Cms\Services\PageService;
use App\Modules\Cms\Services\RecoveryContent;
use Database\Seeders\ClinicPublicDataSeeder;
use Tests\TestCase;

/** Conținutul pentru pacienți pe „Recuperare medicală” și „Kinetoterapie” (0.10.2). */
class RecoveryContentTest extends TestCase
{
    private function page(string $path, string $title, array $blocks, array $seo = []): Page
    {
        $service = app(PageService::class);
        $page = Page::create(['path' => $path, 'title' => $title, 'kind' => Page::KIND_PAGE]);
        $v = $service->saveVersion($page, $blocks, $seo, [], null, null);
        $service->publish($page->fresh(), $v, null);

        return $page->fresh();
    }

    private function html(string $uid, string $html, string $label = 'T'): array
    {
        return ['uid' => $uid, 'type' => 'html', 'label' => $label, 'hidden' => false, 'html' => $html];
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ClinicPublicDataSeeder::class);
        $this->page('/', 'Acasă', [$this->html('a', '<section><div class="container"><h1>Acasă</h1></div></section>')]);
        $this->page('/recuperare-medicala-mures', 'Recuperare', [
            $this->html('h', '<section><div class="container"><h1>Recuperare medicală în Târgu Mureș</h1><p>Text original.</p></div></section>'),
            $this->html('sv-geo-servicii', '<div data-sv-widget="servicii"></div>'),
        ], ['title' => 'Recuperare medicală Târgu Mureș | SEVALIA', 'service_name' => 'Recuperare medicală']);
        $this->page('/kinetoterapie', 'Kinetoterapie', [
            $this->html('k', '<section><div class="container"><h1>Kinetoterapie</h1><p>Text original.</p></div></section>'),
            $this->html('cta', '<section><p>Programează-te</p></section>', 'CALL TO ACTION'),
        ], ['title' => 'Kinetoterapie Târgu Mureș | SEVALIA']);
    }

    public function test_adds_patient_sections_and_faq_before_the_automatic_sections_once(): void
    {
        $result = RecoveryContent::run(app(PageService::class));
        $this->assertSame(['/recuperare-medicala-mures', '/kinetoterapie'], $result['pages']);

        $blocks = Page::where('path', '/recuperare-medicala-mures')->first()->publishedVersion->blocks;
        $this->assertSame(['h', 'sv-rec-intro', 'sv-rec-pasi', 'sv-rec-operatii', 'sv-rec-practic', 'sv-rec-faq', 'sv-geo-servicii'], array_column($blocks, 'uid'));
        $kineto = Page::where('path', '/kinetoterapie')->first()->publishedVersion;
        $this->assertSame(['k', 'sv-kt-afectiuni', 'sv-kt-faq', 'cta'], array_column($kineto->blocks, 'uid'));
        $this->assertSame('Kinetoterapie', $kineto->seo['service_name']);

        $html = (string) $this->get('/recuperare-medicala-mures')->assertOk()->getContent();
        $this->assertStringContainsString('Text original.', $html);
        $this->assertStringContainsString('<h2>Cum decurge un program de recuperare</h2>', $html);
        $this->assertStringContainsString('Recuperare după proteză de genunchi sau de șold', $html);
        $this->assertStringContainsString('href="tel:+40365403001"', $html);
        // O singură H1 (cea originală).
        $this->assertSame(1, substr_count($html, '<h1'));
        // Întrebările frecvente ajung în datele structurate.
        $this->assertStringContainsString('"FAQPage"', $html);
        $this->assertStringContainsString('Pot face recuperare medicală cu bilet de trimitere?', $html);
        // Fără tarife inventate.
        $this->assertDoesNotMatchRegularExpression('/\d+\s*(lei|ron)\b/i', strip_tags($html));

        $this->get('/kinetoterapie')->assertOk()->assertSee('Cât costă o ședință de kinetoterapie în Târgu Mureș?')->assertSee('"FAQPage"', false);

        // A doua rulare nu mai schimbă nimic.
        $this->assertSame([], RecoveryContent::run(app(PageService::class))['pages']);
    }

    public function test_page_with_unpublished_draft_is_left_alone(): void
    {
        $page = Page::where('path', '/kinetoterapie')->first();
        app(PageService::class)->saveVersion($page, $page->publishedVersion->blocks, (array) $page->publishedVersion->seo, [], null, null);
        $result = RecoveryContent::run(app(PageService::class));
        $this->assertSame(['/kinetoterapie'], $result['skipped']);
        $this->assertSame(['k', 'cta'], array_column(Page::where('path', '/kinetoterapie')->first()->publishedVersion->blocks, 'uid'));
    }
}
