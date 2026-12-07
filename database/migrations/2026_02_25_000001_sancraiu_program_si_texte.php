<?php

use App\Modules\Cms\Services\PageService;
use App\Modules\Cms\Services\SancraiuPage;
use Illuminate\Database\Migrations\Migration;

/**
 * Sâncraiu de Mureș: programul (dr. Tovissi Gabriela — cabinet și teren; psiholog Godan Ioana) și textele confirmate
 * de clinică la 2026-12-07, pentru instalările care au primit deja pagina în 0.9.11. O pagină editată din CMS nu se
 * suprascrie. La o instalare care nu avea încă locația, migrarea anterioară o creează deja cu aceste date.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Clasă nouă (inexistentă în codul vechi care rulează migrarea): se încarcă din versiunea care se instalează.
        if (! class_exists(SancraiuPage::class)) {
            require_once __DIR__.'/../../app/Modules/Cms/Services/SancraiuPage.php';
        }
        if (! \App\Modules\Cms\Models\Page::where('path', '/')->exists()) {
            return;
        }
        SancraiuPage::refresh(app(PageService::class));
    }

    public function down(): void {}
};
