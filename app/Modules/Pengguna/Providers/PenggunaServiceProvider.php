<?php

declare(strict_types=1);

namespace App\Modules\Pengguna\Providers;

use App\Models\User;
use App\Modules\Pengguna\Http\Controllers\AccountController;
use App\Modules\Pengguna\Http\Controllers\SecurityController;
use App\Modules\Pengguna\Http\Controllers\UserController;
use App\Modules\Pengguna\Policies\UserPolicy;
use App\Platform\Modules\Contracts\GuideSection;
use App\Platform\Modules\Contracts\MenuItem;
use App\Platform\Modules\ModuleServiceProvider;
use App\Platform\Permissions\PermissionRegistry;
use Illuminate\Contracts\Auth\Access\Gate as GateContract;
use Illuminate\Support\Facades\Route;

/**
 * Core module Pengguna (R5, D-021, D-145, D-208): the school's staff accounts under `/pengguna` and the "Keamanan"
 * page (two-step verification per role, D-022). Signed-in staff only (`auth:web`); every action is checked by
 * permission through UserPolicy.
 */
final class PenggunaServiceProvider extends ModuleServiceProvider
{
    /** Route parameter of a staff account; resolves only the school's own staff, never a support user. */
    public const string PARAMETER = 'pengguna';

    public function key(): string
    {
        return 'pengguna';
    }

    public function label(): string
    {
        return 'Pengguna';
    }

    public function isCore(): bool
    {
        return true;
    }

    public function permissions(): array
    {
        $registry = resolve(PermissionRegistry::class);
        $keys = ['pengguna.view', 'pengguna.create', 'pengguna.edit', 'pengguna.delete', 'pengguna.kelola-admin'];

        return array_combine($keys, array_map($registry->label(...), $keys));
    }

    public function menu(): array
    {
        return [
            new MenuItem('pengguna', 'Pengguna', route: 'pengguna.index', permission: 'pengguna.view', icon: 'users', group: 'pengaturan', order: 20),
            new MenuItem('keamanan', 'Keamanan', route: 'pengguna.keamanan', permission: 'sistem.keamanan', icon: 'shield', group: 'pengaturan', order: 30),
            // The support access page (app/Central/Support/routes.php) sits under Keamanan; its own entry makes it easy to find.
            new MenuItem('akses-dukungan', 'Akses dukungan', route: 'dukungan.akses', permission: 'sistem.keamanan', icon: 'life-buoy', group: 'pengaturan', order: 35),
        ];
    }

    public function guideSections(): array
    {
        // Pages live in app/Modules/Panduan/Guide/<page>.md (D-263); a permission hides a section from a role without it.
        return [
            new GuideSection('pengguna', 'Mengelola pengguna', 'pengguna', ['super-admin', 'admin-sekolah'], order: 20, permission: 'pengguna.view'),
            new GuideSection('keamanan', 'Verifikasi dua langkah', 'keamanan', ['super-admin'], order: 30, permission: 'sistem.keamanan'),
        ];
    }

    public function boot(): void
    {
        // Registered once the gate is first used: resolving it here would build the permission registrar and its
        // cache store during boot, before a worker's cache prefix is set.
        $this->callAfterResolving(GateContract::class, static function (GateContract $gate): void {
            $gate->policy(User::class, UserPolicy::class);
        });

        Route::bind(self::PARAMETER, static fn (string $value): User => User::query()
            ->staff()
            ->whereKey(ctype_digit($value) ? (int) $value : 0)
            ->firstOrFail());
    }

    public function routes(): void
    {
        Route::middleware(['auth:web', 'lang:Pengguna'])->prefix('pengguna')->name('pengguna.')->group(static function (): void {
            Route::get('/', [UserController::class, 'index'])->name('index');
            Route::get('tambah', [UserController::class, 'create'])->name('create');
            Route::post('/', [UserController::class, 'store'])->name('store');

            Route::middleware('can:sistem.keamanan')->group(static function (): void {
                Route::get('keamanan', [SecurityController::class, 'show'])->name('keamanan');
                Route::put('keamanan', [SecurityController::class, 'update'])->name('keamanan.update');
            });

            Route::whereNumber(self::PARAMETER)->group(static function (): void {
                Route::get('{pengguna}/ubah', [UserController::class, 'edit'])->name('edit');
                Route::put('{pengguna}', [UserController::class, 'update'])->name('update');
                Route::post('{pengguna}/nonaktifkan', [AccountController::class, 'deactivate'])->name('deactivate');
                Route::post('{pengguna}/aktifkan', [AccountController::class, 'activate'])->name('activate');
                Route::post('{pengguna}/kata-sandi', [AccountController::class, 'resetPassword'])->name('reset-password');
                Route::delete('{pengguna}/verifikasi-dua-langkah', [AccountController::class, 'disableTwoFactor'])->name('two-factor.destroy');
            });
        });
    }
}
