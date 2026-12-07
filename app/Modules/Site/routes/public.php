<?php

use App\Modules\Site\Http\Controllers\BookingController;
use App\Modules\Site\Http\Controllers\FormController;
use App\Modules\Site\Http\Controllers\HubController;
use App\Modules\Site\Http\Controllers\PageController;
use App\Modules\Site\Http\Controllers\SeoController;
use Illuminate\Support\Facades\Route;

Route::get('robots.txt', [SeoController::class, 'robots'])->name('site.robots');
Route::get('sitemap.xml', [SeoController::class, 'sitemap'])->name('site.sitemap');

// Linkurile spre rețelele sociale păstrează adresele Odoo (/website/social/<rețea>).
Route::get('website/social/{network}', [PageController::class, 'social'])->whereIn('network', ['facebook', 'youtube', 'instagram', 'tiktok', 'linkedin'])->name('site.social');

// Paginarea blogului, ca în Odoo: /blog/blog-sevalia-1/page/2
Route::get('blog/blog-sevalia-1/page/{number}', [PageController::class, 'blogPage'])->whereNumber('number')->name('site.blog.page');

Route::post('formular/{form}', [FormController::class, 'submit'])->whereIn('form', ['contact', 'emsella'])
    ->middleware('throttle:20,1')->name('site.form.submit');

// Programarea online cu intervale libere reale (fără sesiune; pașii sunt parametri în URL).
Route::get('programare-online', [BookingController::class, 'show'])->middleware('throttle:120,1')->name('site.booking');
Route::post('programare-online', [BookingController::class, 'submit'])->middleware('throttle:20,1')->name('site.booking.submit');

// Sevalia Hub: rețeaua din județul Mureș — harta, localitățile, specialitățile.
Route::get('zona-mures', [HubController::class, 'index'])->name('site.hub');
Route::get('zona-mures/harta.json', [HubController::class, 'map'])->name('site.hub.map');
Route::get('zona-mures/cauta', [HubController::class, 'search'])->middleware('throttle:60,1')->name('site.hub.search');
Route::get('zona-mures/{uat}', [HubController::class, 'uat'])->where('uat', '[a-z0-9-]+')->name('site.hub.uat');
Route::get('specialitati', [HubController::class, 'specialties'])->name('site.hub.specialties');
