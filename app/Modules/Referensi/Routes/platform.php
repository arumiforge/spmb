<?php

declare(strict_types=1);

use App\Modules\Referensi\Http\Controllers\Platform\ReferenceOverviewController;
use App\Modules\Referensi\Http\Middleware\EnsurePlatformAdmin;
use Illuminate\Support\Facades\Route;

/*
 * Platform Admin pages of Referensi, on the central hosts only. ReferensiServiceProvider requires this file once per
 * central host inside ['web', 'central'] bound to that host, before any school route; `$named` is true for the first
 * host only, so the route name stays unique (`php artisan optimize` caches routes and rejects duplicate names).
 */
$overview = Route::middleware([EnsurePlatformAdmin::class, 'lang:ReferensiPlatform'])
    ->get('/referensi', ReferenceOverviewController::class);

if (($named ?? false) === true) {
    $overview->name('platform.referensi.index');
}
