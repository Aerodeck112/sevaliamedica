<?php

use App\Modules\Cms\Models\Page;
use App\Modules\Cms\Services\HubLaunch;
use App\Modules\Cms\Services\PageService;
use App\Modules\Site\Services\Hub\HubSetup;
use Illuminate\Database\Migrations\Migration;

/**
 * Sevalia Hub: specialitățile și coordonatele locațiilor, secțiunile noi de pe prima pagină (harta județului Mureș,
 * Facebook), linkurile din meniu și din subsol. Paginile /zona-mures, /zona-mures/{localitate} și /specialitati sunt
 * generate de aplicație (HubController). Clasele noi se încarcă din versiunea care se instalează.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['Site/Services/Hub/HubSetup.php', 'Cms/Services/HubLaunch.php'] as $file) {
            $class = 'App\\Modules\\'.str_replace(['/', '.php'], ['\\', ''], $file);
            if (! class_exists($class, false)) {
                require_once __DIR__.'/../../app/Modules/'.$file;
            }
        }
        if (Page::where('path', '/')->exists()) {
            HubLaunch::run(app(PageService::class));
        } else {
            HubSetup::run();
        }
    }

    public function down(): void {}
};
