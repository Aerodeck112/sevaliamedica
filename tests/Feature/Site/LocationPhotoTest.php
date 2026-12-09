<?php

namespace Tests\Feature\Site;

use App\Modules\Clinic\Models\Location;
use App\Modules\Cms\Models\Media;
use App\Modules\Cms\Services\MediaLibrary;
use App\Modules\Identity\Roles;
use App\Modules\Site\Services\Hub\HubSetup;
use App\Modules\Site\Services\Hub\MuresArea;
use Database\Seeders\ClinicPublicDataSeeder;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/** Fotografia locației, încărcată din Clinică → Locații și afișată în fișa de pe harta județului. */
class LocationPhotoTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ClinicPublicDataSeeder::class);
        HubSetup::run();
    }

    private function jpeg(): UploadedFile
    {
        $img = imagecreatetruecolor(800, 500);
        imagefill($img, 0, 0, imagecolorallocate($img, 0, 150, 150));
        $path = tempnam(sys_get_temp_dir(), 'loc').'.jpg';
        imagejpeg($img, $path, 85);

        return new UploadedFile($path, 'intrare.jpg', 'image/jpeg', null, true);
    }

    private function form(Location $loc, array $extra): array
    {
        return $extra + [
            'name' => $loc->name, 'address' => $loc->address, 'city' => $loc->city, 'latitude' => $loc->latitude,
            'longitude' => $loc->longitude, 'site_path' => $loc->site_path, 'is_active' => '1',
            'specialties' => $loc->specialties()->pluck('specialties.id')->all(),
        ];
    }

    public function test_photo_is_uploaded_shown_on_the_map_and_can_be_removed(): void
    {
        $loc = Location::whereNotNull('latitude')->firstOrFail();
        $this->actingAsRole(Roles::MANAGER);
        $this->get(route('panou.clinic.locations.edit', $loc->id))->assertOk()->assertSee('Fotografie a locației')->assertSee('multipart/form-data', false);

        $this->put(route('panou.clinic.locations.update', $loc->id), $this->form($loc, ['photo_media_id_file' => $this->jpeg()]))
            ->assertRedirect(route('panou.clinic.locations.index'));
        $media = Media::findOrFail($loc->refresh()->photo_media_id);
        $this->assertSame($loc->name, $media->alt);

        $payload = app(MuresArea::class)->mapPayload();
        $item = collect($payload['locations'])->firstWhere('slug', $loc->slug);
        $this->assertNotNull($item['photo']);
        $this->assertStringStartsWith('/media/', $item['photo']);
        $this->get(route('panou.clinic.locations.edit', $loc->id))->assertSee('Elimină fotografia');

        // Salvarea fără fișier nou păstrează fotografia; „elimină” o scoate.
        $this->put(route('panou.clinic.locations.update', $loc->id), $this->form($loc->refresh(), []));
        $this->assertSame($media->id, $loc->refresh()->photo_media_id);
        $this->put(route('panou.clinic.locations.update', $loc->id), $this->form($loc, ['photo_media_id_remove' => '1']));
        $this->assertNull($loc->refresh()->photo_media_id);
        $this->assertNull(collect(app(MuresArea::class)->mapPayload()['locations'])->firstWhere('slug', $loc->slug)['photo']);
    }

    public function test_only_images_are_accepted_and_the_id_cannot_be_set_directly(): void
    {
        $loc = Location::whereNotNull('latitude')->firstOrFail();
        $this->actingAsRole(Roles::MANAGER);
        $svg = UploadedFile::fake()->createWithContent('x.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
        $this->put(route('panou.clinic.locations.update', $loc->id), $this->form($loc, ['photo_media_id_file' => $svg]))
            ->assertSessionHasErrors('photo_media_id_file');

        $other = app(MediaLibrary::class)->upload($this->jpeg());
        $this->put(route('panou.clinic.locations.update', $loc->id), $this->form($loc, ['photo_media_id' => $other->id]));
        $this->assertNull($loc->refresh()->photo_media_id);
    }
}
