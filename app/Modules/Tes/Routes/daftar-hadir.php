<?php

declare(strict_types=1);

use App\Modules\Tes\Http\Controllers\DaftarHadir\DaftarHadirController;
use App\Modules\Tes\Providers\TesServiceProvider;
use Illuminate\Support\Facades\Route;

/*
 * The attendance sheet of one session (R15a; D-153), inside the module group (`web`, `school`, `module:tes`).
 * Permission `tes.kehadiran`: whoever records attendance may print the list for the room.
 */
Route::middleware(['auth:web', 'can:'.TesServiceProvider::ATTEND, 'lang:TesDaftarHadir'])
    ->get('admin/tes/sesi/{testSession}/daftar-hadir', DaftarHadirController::class)
    ->whereNumber('testSession')
    ->name('tes.daftar-hadir');
