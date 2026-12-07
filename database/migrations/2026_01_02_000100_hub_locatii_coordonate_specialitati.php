<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sevalia Hub (rețeaua de locații din județul Mureș): coordonatele fiecărei locații (harta județului și distanțele),
 * pagina ei de pe site, un rezumat scurt și specialitățile oferite în fiecare locație. Toate se editează din
 * Administrare → Locații / Specialități.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('locations', function (Blueprint $table) {
            if (! Schema::hasColumn('locations', 'latitude')) {
                $table->decimal('latitude', 9, 6)->nullable()->after('map_query');
                $table->decimal('longitude', 9, 6)->nullable()->after('latitude');
                $table->string('site_path', 190)->nullable()->after('longitude')->comment('Pagina locației pe site');
                $table->string('site_summary', 190)->nullable()->after('site_path')->comment('Rezumat afișat pe hartă și pe paginile hub');
            }
        });
        Schema::table('specialties', function (Blueprint $table) {
            if (! Schema::hasColumn('specialties', 'site_path')) {
                $table->string('site_path', 190)->nullable()->after('description')->comment('Pagina specialității pe site');
            }
        });
        if (! Schema::hasTable('location_specialty')) {
            Schema::create('location_specialty', function (Blueprint $table) {
                $table->foreignId('location_id')->constrained()->cascadeOnDelete();
                $table->foreignId('specialty_id')->constrained()->cascadeOnDelete();
                $table->primary(['location_id', 'specialty_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('location_specialty');
        Schema::table('specialties', fn (Blueprint $t) => $t->dropColumn('site_path'));
        Schema::table('locations', fn (Blueprint $t) => $t->dropColumn(['latitude', 'longitude', 'site_path', 'site_summary']));
    }
};
