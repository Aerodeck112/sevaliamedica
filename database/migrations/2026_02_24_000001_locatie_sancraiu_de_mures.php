<?php

use App\Modules\Cms\Services\PageService;
use App\Modules\Cms\Services\SancraiuLaunch;
use App\Modules\Site\Services\Announcement;
use Illuminate\Database\Migrations\Migration;

/**
 * Locația nouă Sevalia Sâncraiu de Mureș (deschidere 2026-12-08): locație, specialități, pagina dedicată, cardul de pe
 * /locatii, meniul „Locații” și anunțul de pe site (vezi App\Modules\Cms\Services\SancraiuLaunch). La o instalare
 * nouă se aplică după importul arhivei. Clasele noi se încarcă din versiunea care se instalează (migrarea rulează în
 * timpul actualizării cu codul vechi).
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach ([\App\Modules\Cms\Services\SancraiuPage::class => 'app/Modules/Cms/Services/SancraiuPage.php', SancraiuLaunch::class => 'app/Modules/Cms/Services/SancraiuLaunch.php', Announcement::class => 'app/Modules/Site/Services/Announcement.php'] as $class => $file) {
            if (! class_exists($class)) {
                require_once __DIR__.'/../../'.$file;
            }
        }
        if (! \App\Modules\Cms\Models\Page::where('path', '/')->exists()) {
            return;
        }
        SancraiuLaunch::run(app(PageService::class));
    }

    public function down(): void
    {
        // Pagina, locația și anunțul se pot modifica sau dezactiva din panou; nu se șterg automat.
    }
};
