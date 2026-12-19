<?php

declare(strict_types=1);

use App\Modules\Pendaftaran\Staff\Changes\RegistrationChangesController;
use App\Modules\Pendaftaran\Staff\Detail\RegistrationDetailController;
use Illuminate\Support\Facades\Route;

/*
 * Staff page of one registration and its changes with a reason (R13, D-251). Loaded by the module provider behind
 * the module middleware; the registration binds on the tenant connection (model connection).
 */
Route::middleware(['auth:web', 'lang:PendaftaranStafDetail,Pendaftaran'])
    ->prefix('admin/pendaftar')
    ->name('pendaftar.')
    ->group(static function (): void {
        Route::get('{registration}', [RegistrationDetailController::class, 'show'])
            ->middleware('can:pendaftar.view')->whereNumber('registration')->name('show');
        Route::put('{registration}', [RegistrationChangesController::class, 'update'])
            ->middleware('can:pendaftar.edit')->whereNumber('registration')->name('update');
        Route::put('{registration}/kelas-gelombang', [RegistrationChangesController::class, 'placement'])
            ->middleware('can:pendaftar.edit')->whereNumber('registration')->name('placement');
        Route::post('{registration}/batal', [RegistrationChangesController::class, 'cancel'])
            ->middleware('can:pendaftar.edit')->whereNumber('registration')->name('cancel');
        Route::post('{registration}/pulihkan', [RegistrationChangesController::class, 'restore'])
            ->middleware('can:pendaftar.edit')->whereNumber('registration')->name('restore');
        Route::delete('{registration}', [RegistrationChangesController::class, 'destroy'])
            ->middleware('can:pendaftar.delete')->whereNumber('registration')->name('destroy');
    });
