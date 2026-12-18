<?php

declare(strict_types=1);

use App\Auth\Http\Controllers\DasborController;
use App\Auth\Http\Controllers\PasskeyRegistrationController;
use App\Auth\Http\Controllers\PasskeySignInController;
use App\Auth\Http\Controllers\PasswordChangeController;
use App\Auth\Http\Controllers\SignInController;
use App\Auth\Http\Controllers\SignOutController;
use App\Auth\Http\Controllers\TwoFactorChallengeController;
use App\Auth\Http\Controllers\TwoFactorSetupController;
use App\Modules\Profil\Http\Controllers\PasswordController as ProfilePasswordController;
use App\Modules\Profil\Http\Controllers\ProfileController;
use App\Modules\Profil\Http\Controllers\TwoFactorController as ProfileTwoFactorController;
use App\Tenancy\DomainSchoolFinder;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;

/*
 * Sign-in routes of both hosts (R5, D-206, D-207), loaded by App\Auth\AuthServiceProvider. The same paths exist on
 * a central host (Platform Admins, guard `platform`) and on a school host (staff, guard `web`); AuthContext picks
 * the guard per request.
 *
 * Central copies are bound to each central host and registered first, so a central host never reaches the school
 * copies (which answer 404 there through `school`). Only the school copies are named: route('masuk') etc. build a
 * URL on the current host, so they serve both hosts; central route names would repeat per host and break
 * `route:cache`. Every route has an isolation case (tests/Isolation/RouteCoverage.php).
 *
 * The own-account page "Profil saya" (`/profil`) is the core module Profil (app/Modules/Profil). Its routes sit
 * here rather than in the module's routes(), because module routes load on school hosts only and Platform Admins
 * need the same page on the central host; see App\Modules\Profil\Providers\ProfilServiceProvider.
 */

$signIn = static function (bool $named): void {
    $as = static fn (RoutingRoute $route, string $routeName): RoutingRoute => $named ? $route->name($routeName) : $route;

    Route::middleware('guest')->group(function () use ($as): void {
        $as(Route::get('masuk', [SignInController::class, 'show']), 'masuk');
        $as(Route::post('masuk', [SignInController::class, 'store'])->middleware('throttle:30,1'), 'masuk.kirim');
        $as(Route::get('masuk/verifikasi', [TwoFactorChallengeController::class, 'show']), 'masuk.verifikasi');
        $as(Route::post('masuk/verifikasi', [TwoFactorChallengeController::class, 'store'])->middleware('throttle:30,1'), 'masuk.verifikasi.kirim');
        $as(Route::post('masuk/passkey/opsi', [PasskeySignInController::class, 'options'])->middleware('throttle:30,1'), 'masuk.passkey.opsi');
        $as(Route::post('masuk/passkey', [PasskeySignInController::class, 'store'])->middleware('throttle:30,1'), 'masuk.passkey');
    });

    Route::middleware('auth')->group(function () use ($as): void {
        $as(Route::post('keluar', SignOutController::class), 'keluar');
        $as(Route::get('ganti-kata-sandi', [PasswordChangeController::class, 'show']), 'ganti-kata-sandi');
        $as(Route::post('ganti-kata-sandi', [PasswordChangeController::class, 'store']), 'ganti-kata-sandi.simpan');
        $as(Route::get('atur-verifikasi', [TwoFactorSetupController::class, 'show']), 'atur-verifikasi');
        $as(Route::post('atur-verifikasi', [TwoFactorSetupController::class, 'store'])->middleware('throttle:30,1'), 'atur-verifikasi.simpan');
        $as(Route::get('atur-verifikasi/kode-cadangan', [TwoFactorSetupController::class, 'codes']), 'atur-verifikasi.kode-cadangan');
        $as(Route::post('profil/passkey/opsi', [PasskeyRegistrationController::class, 'options']), 'profil.passkey.opsi');
        $as(Route::post('profil/passkey', [PasskeyRegistrationController::class, 'store']), 'profil.passkey.simpan');
        // `{id}`, not `{passkey}`: the package's global `passkey` binding would look in the wrong table on a school.
        $as(Route::delete('profil/passkey/{id}', [PasskeyRegistrationController::class, 'destroy'])->whereNumber('id'), 'profil.passkey.hapus');

        // Profil (app/Modules/Profil): the page, the name, the password and two-step verification.
        Route::middleware('lang:Profil')->group(function () use ($as): void {
            $as(Route::get('profil', [ProfileController::class, 'show']), 'profil');
            $as(Route::put('profil', [ProfileController::class, 'update']), 'profil.simpan');
            $as(Route::put('profil/kata-sandi', [ProfilePasswordController::class, 'update'])->middleware('throttle:10,1'), 'profil.kata-sandi.simpan');
            $as(Route::post('profil/verifikasi/kode-cadangan', [ProfileTwoFactorController::class, 'regenerate'])->middleware('throttle:10,1'), 'profil.verifikasi.kode-cadangan');
            $as(Route::delete('profil/verifikasi', [ProfileTwoFactorController::class, 'destroy'])->middleware('throttle:10,1'), 'profil.verifikasi.hapus');
        });
    });
};

foreach (resolve(DomainSchoolFinder::class)->centralHosts() as $centralHost) {
    Route::domain($centralHost)->middleware(['web', 'central', 'lang:Akun'])->group(static fn () => $signIn(false));
}

Route::middleware(['web', 'school', 'lang:Akun'])->group(function () use ($signIn): void {
    $signIn(true);

    Route::middleware('auth')->get('dasbor', DasborController::class)->name('dasbor');
});
