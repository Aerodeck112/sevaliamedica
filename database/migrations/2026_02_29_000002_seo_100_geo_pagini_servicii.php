<?php

use App\Modules\Cms\Models\Page;
use App\Modules\Cms\Services\PageService;
use App\Modules\Cms\Services\SeoLaunch;
use Illuminate\Database\Migrations\Migration;

/**
 * Scor SEO 100: titluri și descrieri în limite, pagina de confirmare exclusă din Google, paginile informative
 * marcate ca atare, H1 cu localitatea pe „Recuperare medicală” și secțiunile geo (localitățile din zonă, terapiile
 * de recuperare) pe paginile de servicii. Clasa nouă se încarcă din versiunea care se instalează.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! class_exists(SeoLaunch::class, false)) {
            require_once __DIR__.'/../../app/Modules/Cms/Services/SeoLaunch.php';
        }
        if (Page::where('path', '/')->exists()) {
            SeoLaunch::run(app(PageService::class));
        }
    }

    public function down(): void {}
};
