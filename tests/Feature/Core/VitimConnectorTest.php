<?php

namespace Tests\Feature\Core;

use App\Modules\Cms\Models\Page;
use App\Modules\Cms\Services\PageService;
use App\Modules\Identity\Roles;
use App\Support\Vitim;
use Database\Seeders\ClinicPublicDataSeeder;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Legătura cu panoul VITIM AI: doar comenzi semnate, doar remedieri SEO, doar pe paginile publice indexabile.
 * Nimic despre pacienți nu pleacă spre panou.
 */
class VitimConnectorTest extends TestCase
{
    private const KEY = 'pk_test_sevalia';

    private const SECRET = 'secret-de-test-doar-pentru-teste';

    private string $state;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ClinicPublicDataSeeder::class);
        $this->state = storage_path('app/vitim.json');
        @unlink($this->state);
        Vitim::forget();
    }

    protected function tearDown(): void
    {
        @unlink($this->state);
        Vitim::forget();
        parent::tearDown();
    }

    private function connect(): void
    {
        config(['services.vitim.code' => 'VITIM1-'.rtrim(strtr(base64_encode((string) json_encode(['u' => 'https://ai.vitim.ro', 'k' => self::KEY, 's' => self::SECRET])), '+/', '-_'), '=')]);
    }

    /** @param  array<string, mixed>  $payload */
    private function command(array $payload, ?string $secret = null): TestResponse
    {
        $body = (string) json_encode($payload);
        $ts = (string) time();
        $nonce = Str::random(32);

        return $this->call('POST', '/vitim/command', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_VITIM_KEY' => self::KEY, 'HTTP_X_VITIM_TIMESTAMP' => $ts,
            'HTTP_X_VITIM_NONCE' => $nonce, 'HTTP_X_VITIM_SIGNATURE' => hash_hmac('sha256', $ts.'.'.$nonce.'.'.$body, $secret ?? self::SECRET)], $body);
    }

    private function publish(string $path): void
    {
        $page = Page::create(['path' => $path, 'title' => 'Pagină demonstrativă', 'kind' => Page::KIND_PAGE]);
        $service = app(PageService::class);
        $html = '<section class="s_text_block"><div class="container"><h1>Pagină demonstrativă</h1><p>Text demonstrativ al paginii, destul de lung cât să poată fi folosit ca descriere.</p>'
            .'<img src="/media/sala-de-kinetoterapie.jpg"></div></section>';
        $version = $service->saveVersion($page, [['uid' => 'b1', 'type' => 'html', 'label' => 'Text', 'hidden' => false, 'html' => $html]], [], [], null, null);
        $service->publish($page->fresh(), $version, null);
    }

    public function test_without_a_connection_code_nothing_is_accepted_and_nothing_is_sent(): void
    {
        Http::fake();

        $this->command(['action' => 'seo_fix', 'target' => 'alt'])->assertStatus(401);
        $this->assertFalse(Vitim::heartbeat());
        Http::assertNothingSent();
        $this->assertFileDoesNotExist($this->state);
    }

    /** O pagină publică simplă, servită prin grupul „web” al platformei (deci și prin conector). */
    private function barePage(): void
    {
        Route::middleware('web')->get('/proba-conector', fn () => response('<html><head><title>Probă</title></head><body><main><p>'
            .'Text demonstrativ al paginii, destul de lung cât să poată fi folosit ca descriere a ei.</p><img src="/media/sala-de-kinetoterapie.jpg"></main></body></html>'));
        Route::middleware('web')->get('/proba-personala', fn () => response('<html><head><title>Programarea mea</title><meta name="robots" content="noindex, nofollow"></head>'
            .'<body><p>Date demonstrative ale unei programări, care nu trebuie atinse de nimic.</p><img src="/media/x.jpg"></body></html>'));
    }

    public function test_a_signed_fix_completes_what_a_public_page_lacks_and_leaves_platform_pages_as_they_are(): void
    {
        $this->connect();
        $this->barePage();
        $this->publish('/pagina-demonstrativa');
        $before = (string) $this->get('/pagina-demonstrativa')->assertOk()->getContent();

        // cererea semnată trece fără jeton CSRF; cea nesemnată sau din afara listei nu
        $this->command(['action' => 'seo_fix', 'target' => 'alt'], 'alt-secret')->assertStatus(401);
        $this->command(['action' => 'backup'])->assertStatus(422);
        $this->command(['action' => 'seo_fix', 'target' => 'title.meta.lang.viewport.alt.llms.robots', 'data' => ['name' => 'Clinică demonstrativă']])
            ->assertOk()->assertJson(['ok' => true, 'applied' => ['title', 'meta', 'lang', 'viewport', 'alt']]);

        // o pagină căreia îi lipsesc etichetele le primește
        $bare = (string) $this->get('/proba-conector')->assertOk()->getContent();
        $this->assertStringContainsString('<img alt="Sala de kinetoterapie" src="/media/sala-de-kinetoterapie.jpg">', $bare);
        $this->assertStringContainsString('<meta name="description" content="Text demonstrativ al paginii', $bare);
        $this->assertStringContainsString('rel="canonical"', $bare);
        $this->assertStringContainsString('<title>Probă</title>', $bare);

        // paginile platformei au deja totul: rămân cu etichetele lor, o singură dată
        $after = (string) $this->get('/pagina-demonstrativa')->assertOk()->getContent();
        foreach (['<title>', 'rel="canonical"', 'name="description"', 'name="viewport"', 'property="og:title"', '<img', 'alt=""', 'ld+json'] as $tag) {
            $this->assertSame(substr_count($before, $tag), substr_count($after, $tag), $tag);
        }
        // /llms.txt rămâne al modulului Marketing
        $this->assertArrayNotHasKey('llms', json_decode((string) file_get_contents($this->state), true)['fixes']);
    }

    public function test_personal_pages_and_signed_in_users_never_get_modified_pages(): void
    {
        $this->connect();
        $this->barePage();
        $this->command(['action' => 'seo_fix', 'target' => 'alt.meta'])->assertOk();

        // linkurile personale („noindex”) rămân exact cum le-a scris platforma
        $personal = (string) $this->get('/proba-personala')->assertOk()->getContent();
        $this->assertStringContainsString('<img src="/media/x.jpg">', $personal);
        $this->assertStringNotContainsString('canonical', $personal);

        $this->actingAsRole(Roles::ADMIN_TEHNIC);
        $this->assertStringContainsString('<img src="/media/sala-de-kinetoterapie.jpg">', (string) $this->get('/proba-conector')->getContent());
    }

    public function test_the_heartbeat_sends_versions_and_nothing_about_the_clinic(): void
    {
        $this->connect();
        Http::fake(['ai.vitim.ro/*' => Http::response(['ok' => true])]);

        $this->assertTrue(Vitim::heartbeat());

        Http::assertSent(function ($request) {
            $data = $request->data();

            return $request->url() === 'https://ai.vitim.ro/connector/v1/heartbeat'
                && array_diff(array_keys($data), ['platform', 'site_url', 'connector_version', 'php_version', 'core_version', 'app_version', 'disk_free_mb', 'https', 'command_url', 'remote_fixes']) === []
                && str_ends_with($data['command_url'], '/vitim/command');
        });
    }
}
