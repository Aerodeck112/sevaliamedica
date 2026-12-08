<?php

use App\Modules\Site\Services\PageCache;
use Illuminate\Database\Migrations\Migration;

/**
 * Adresa canonică urmează acum APP_URL (config/sevalia.php). Paginile publice puse în cache conțin încă vechiul
 * canonical (www.sevalia.ro, care redirecționa la sevalia.ro): cache-ul se golește, ca Google să primească noua adresă.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (class_exists(PageCache::class)) {
            PageCache::flush();
        }
    }

    public function down(): void {}
};
