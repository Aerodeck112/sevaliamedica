<?php

namespace Tests\Feature\Updates;

use App\Modules\Identity\Roles;
use App\Modules\Updates\Models\UpdateRun;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\BuildsTestPackages;
use Tests\Concerns\UsesIsolatedDeployment;
use Tests\TestCase;

/** Actualizare la un clic din release-urile GitHub (pachete semnate). */
class UpdateChannelTest extends TestCase
{
    use BuildsTestPackages, UsesIsolatedDeployment;

    private const API = 'https://api.github.com/repos/clinica-test/sevalia';

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpIsolatedDeployment();
        $this->setUpTestPackages();
        config(['updates.channel' => ['enabled' => true, 'repository' => 'clinica-test/sevalia', 'token' => null]]);
        Cache::flush();
    }

    protected function tearDown(): void
    {
        if (app()->isDownForMaintenance()) {
            app()->maintenanceMode()->deactivate();
        }
        $this->tearDownTestPackages();
        $this->tearDownIsolatedDeployment();
        parent::tearDown();
    }

    private function release(string $version, int $assetId, int $size, array $extra = []): array
    {
        return $extra + [
            'tag_name' => 'v'.$version, 'draft' => false, 'prerelease' => false, 'body' => "Modificări în $version",
            'published_at' => '2026-12-08T20:00:00Z', 'html_url' => 'https://github.com/clinica-test/sevalia/releases/tag/v'.$version,
            'assets' => [['id' => $assetId, 'name' => 'sevalia-'.$version.'-update.zip', 'size' => $size]],
        ];
    }

    private function fakeGithub(string $zip, array $releases): void
    {
        Http::fake([
            self::API.'/releases?*' => Http::response($releases),
            self::API.'/releases/assets/22' => Http::response(file_get_contents($zip), 200, ['Content-Type' => 'application/octet-stream']),
            '*' => Http::response('neașteptat', 500),
        ]);
    }

    public function test_one_click_downloads_verifies_and_installs_the_newest_release(): void
    {
        $zip = $this->buildPackage('0.2.0');
        $this->fakeGithub($zip, [
            $this->release('0.3.0', 33, 10, ['draft' => true]),           // ciornă: ignorată
            $this->release('0.2.0', 22, filesize($zip)),
            $this->release('0.0.9', 9, 10),                               // mai veche: ignorată
            ['tag_name' => 'v0.4.0', 'draft' => false, 'prerelease' => false, 'assets' => []], // fără pachet
        ]);
        $this->actingAsRole(Roles::ADMIN_TEHNIC);
        $this->get(route('panou.updates.index'))->assertOk()
            ->assertSee('Versiune nouă disponibilă: 0.2.0')->assertSee('Modificări în 0.2.0')->assertSee('Instalează versiunea 0.2.0');

        // Fără reconfirmarea parolei nu se descarcă nimic.
        $this->post(route('panou.updates.install-latest'), ['version' => '0.2.0'])->assertRedirect(route('panou.reauth'));
        $this->assertSame(0, UpdateRun::count());

        $response = $this->withRecentReauth()->post(route('panou.updates.install-latest'), ['version' => '0.2.0']);
        $run = UpdateRun::firstOrFail();
        $response->assertRedirect(route('panou.updates.show', $run->uuid));
        $this->assertSame('running', $run->status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'updates.channel_download', 'subject_id' => $run->id]);

        for ($i = 0; $i < 40 && $run->refresh()->status === 'running'; $i++) {
            $this->post(route('panou.updates.advance', $run->uuid));
        }
        $this->assertSame('completed', $run->refresh()->status, (string) $run->error);
    }

    public function test_unsigned_or_tampered_package_from_the_channel_is_rejected(): void
    {
        $zip = $this->buildPackage('0.2.0', key: $this->untrustedSecretKey);
        $this->fakeGithub($zip, [$this->release('0.2.0', 22, filesize($zip))]);
        $this->actingAsRole(Roles::ADMIN_TEHNIC);
        $this->get(route('panou.updates.index'));
        $this->withRecentReauth()->post(route('panou.updates.install-latest'), ['version' => '0.2.0'])
            ->assertSessionHasErrors('channel');
        $this->assertSame(0, UpdateRun::count());
        $this->assertFalse(app()->isDownForMaintenance());
    }

    public function test_only_the_version_shown_is_installed_and_errors_are_reported(): void
    {
        $zip = $this->buildPackage('0.2.0');
        $this->fakeGithub($zip, [$this->release('0.2.0', 22, filesize($zip))]);
        $this->actingAsRole(Roles::ADMIN_TEHNIC);
        $this->withRecentReauth()->post(route('panou.updates.install-latest'), ['version' => '0.3.0'])->assertSessionHasErrors('channel');
        $this->assertSame(0, UpdateRun::count());

        $mode = 'down';
        Http::swap(new Factory);
        Http::fake(function () use (&$mode) {
            return $mode === 'down' ? Http::response('', 503) : Http::response([]);
        });
        $this->post(route('panou.updates.check'))->assertSessionHasErrors('channel');
        $this->get(route('panou.updates.index'))->assertSee('Ultima verificare a eșuat');

        $mode = 'up';
        $this->post(route('panou.updates.check'))->assertSessionHas('status', 'Aveți cea mai nouă versiune.');
    }

    public function test_other_roles_cannot_use_the_channel(): void
    {
        $this->actingAsRole(Roles::MANAGER);
        $this->post(route('panou.updates.check'))->assertForbidden();
        $this->withRecentReauth()->post(route('panou.updates.install-latest'), ['version' => '0.2.0'])->assertForbidden();
    }
}
