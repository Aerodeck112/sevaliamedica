<?php

use App\Modules\Cms\Services\FooterLocations;
use App\Modules\Cms\Services\PageService;
use Illuminate\Database\Migrations\Migration;

/**
 * Subsolul: locațiile (Unirii, Maurer, Band, Sâncraiu de Mureș) ca grilă de carduri cu hărți mici, în locul hărților
 * puse una sub alta (cerut de clinică la 2026-12-07). Clasa nouă se încarcă din versiunea care se instalează.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! class_exists(FooterLocations::class)) {
            require_once __DIR__.'/../../app/Modules/Cms/Services/FooterLocations.php';
        }
        FooterLocations::publish(app(PageService::class));
    }

    public function down(): void {}
};
