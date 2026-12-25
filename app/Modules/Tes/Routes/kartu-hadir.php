<?php

declare(strict_types=1);

use App\Modules\Kartu\Providers\KartuServiceProvider;
use App\Modules\Tes\Http\Controllers\KartuHadir\KartuHadirController;
use App\Modules\Tes\Providers\TesServiceProvider;
use App\Platform\Modules\ModuleRegistry;
use Illuminate\Support\Facades\Route;

/*
 * "Catat Hadir" on a scanned card (R15a; D-151, D-268), inside the module group (`web`, `school`, `module:tes`).
 * It answers the card check page of the Kartu module, so that module must be on as well.
 */
Route::middleware(['auth:web', ModuleRegistry::MIDDLEWARE.':'.KartuServiceProvider::KEY, 'can:'.TesServiceProvider::ATTEND, 'lang:TesKartuHadir'])
    ->post('admin/tes/kartu/{token}/hadir', KartuHadirController::class)
    ->name('tes.kartu.hadir');
