<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Fotografia fiecărei locații (din biblioteca media), afișată în fișa locației pe harta județului. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('locations', 'photo_media_id')) {
            Schema::table('locations', function (Blueprint $table) {
                $table->foreignId('photo_media_id')->nullable()->after('site_summary')->constrained('media')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('locations', 'photo_media_id')) {
            Schema::table('locations', function (Blueprint $table) {
                $table->dropConstrainedForeignId('photo_media_id');
            });
        }
    }
};
