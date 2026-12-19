<?php

declare(strict_types=1);

use App\Modules\Situs\Http\Controllers\RobotsController;
use App\Modules\Situs\Http\Controllers\ShareImageController;
use App\Modules\Situs\Http\Controllers\SitemapController;
use Illuminate\Support\Facades\Route;

/*
 * SEO routes of a school host (D-149, D-235), outside the module gate and without the `web` group (no session, no
 * cookie): loaded behind ['school'] by SitusServiceProvider. public/robots.txt must not exist (the web server would
 * answer it for every host).
 */
Route::get('sitemap.xml', SitemapController::class)->name('situs.sitemap');
Route::get('robots.txt', RobotsController::class)->name('situs.robots');
Route::get('aset/situs/gambar-bagikan.png', ShareImageController::class)->name('situs.gambar-bagikan');
