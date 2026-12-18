<?php

declare(strict_types=1);

use App\Modules\Referensi\Http\Controllers\Lookup\OriginSchoolSearchController;
use App\Modules\Referensi\Http\Controllers\Lookup\RegionListController;
use App\Modules\Referensi\Http\Controllers\Lookup\RegionSearchController;
use Illuminate\Support\Facades\Route;

/*
 * Public lookups of the registration form (no account, D-008), JSON. Loaded behind ['web', 'school',
 * 'module:referensi'] (ReferensiServiceProvider). Each has its own per-IP limit (the throttle prefix keeps the
 * counters apart); the cache store is per school, so are the counters.
 */
Route::get('/sekolah-asal/cari', OriginSchoolSearchController::class)
    ->middleware('throttle:'.OriginSchoolSearchController::PER_MINUTE.',1,referensi-sekolah-asal')
    ->name('referensi.sekolah-asal.cari');

Route::get('/wilayah/daftar', RegionListController::class)
    ->middleware([
        'throttle:'.RegionListController::PER_MINUTE.',1,referensi-wilayah-daftar',
        'cache.headers:public;max_age='.RegionListController::MAX_AGE.';etag',
    ])
    ->name('referensi.wilayah.daftar');

Route::get('/wilayah/cari', RegionSearchController::class)
    ->middleware([
        'throttle:'.RegionSearchController::PER_MINUTE.',1,referensi-wilayah-cari',
        'cache.headers:public;max_age='.RegionSearchController::MAX_AGE.';etag',
    ])
    ->name('referensi.wilayah.cari');
