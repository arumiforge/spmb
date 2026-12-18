<?php

declare(strict_types=1);

use App\Modules\Referensi\Http\Controllers\Admin\OriginSchoolController;
use Illuminate\Support\Facades\Route;

/*
 * Staff pages of Referensi (loaded behind ['web', 'school', 'module:referensi'] by the module registry): the school's
 * own list of origin schools. Indonesian slugs, as on the old `react` branch.
 */
Route::middleware(['auth', 'can:referensi.kelola', 'lang:Referensi'])
    ->prefix('admin/referensi/sekolah')
    ->name('referensi.sekolah.')
    ->controller(OriginSchoolController::class)
    ->group(static function (): void {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::put('{sekolah}', 'update')->whereNumber('sekolah')->name('update');
        Route::post('{sekolah}/nonaktifkan', 'deactivate')->whereNumber('sekolah')->name('deactivate');
        Route::post('{sekolah}/aktifkan', 'activate')->whereNumber('sekolah')->name('activate');
    });
