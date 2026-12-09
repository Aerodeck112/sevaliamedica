<?php

use App\Modules\Cms\Models\Page;
use App\Modules\Cms\Services\PageService;
use App\Modules\Cms\Services\SancraiuPage;
use App\Modules\Cms\Services\SancraiuStaff;
use Illuminate\Database\Migrations\Migration;

/**
 * Sâncraiu de Mureș: numele corect „dr. Tovissi Gabriella” și medicul de familie și psihologul în Clinică → Personal
 * (formularul de programare, programarea online, calendarul recepției), cu programul de cabinet confirmat.
 * După tabelele de programări (2026_03_02). Clasele se încarcă din versiunea care se instalează.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['SancraiuPage' => SancraiuPage::class, 'SancraiuStaff' => SancraiuStaff::class] as $file => $class) {
            if (! class_exists($class, false)) {
                require_once __DIR__.'/../../app/Modules/Cms/Services/'.$file.'.php';
            }
        }
        if (Page::where('path', '/')->exists()) {
            SancraiuStaff::run(app(PageService::class));
        }
    }

    public function down(): void {}
};
