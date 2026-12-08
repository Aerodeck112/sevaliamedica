<?php

use App\Modules\Cms\Models\Page;
use App\Modules\Cms\Services\PageService;
use App\Modules\Cms\Services\RecoveryContent;
use Illuminate\Database\Migrations\Migration;

/**
 * Conținut pentru pacienți pe „Recuperare medicală” și „Kinetoterapie”: pentru cine, cum decurge, orientări după
 * operații, ce aduceți, semne de alarmă și întrebări frecvente (FAQPage). Clasa nouă se încarcă din versiunea care
 * se instalează.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! class_exists(RecoveryContent::class, false)) {
            require_once __DIR__.'/../../app/Modules/Cms/Services/RecoveryContent.php';
        }
        if (Page::where('path', '/')->exists()) {
            RecoveryContent::run(app(PageService::class));
        }
    }

    public function down(): void {}
};
