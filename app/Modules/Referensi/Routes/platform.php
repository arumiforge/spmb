<?php

declare(strict_types=1);

use App\Modules\Referensi\Http\Controllers\Platform\ReferenceOverviewController;
use Illuminate\Support\Facades\Route;

/*
 * Platform Admin pages of Referensi, on the central hosts only. ReferensiServiceProvider requires this file once per
 * central host inside ['web', 'central'] bound to that host, before any school route; `$named` is true for the first
 * host only, so the route name stays unique (`php artisan optimize` caches routes and rejects duplicate names).
 * Platform Admins only (`auth:platform`, D-206); a guest is sent to the sign-in page.
 */
$overview = Route::middleware(['auth:platform', 'lang:ReferensiPlatform'])
    ->get('/referensi', ReferenceOverviewController::class);

if (($named ?? false) === true) {
    $overview->name('platform.referensi.index');
}
