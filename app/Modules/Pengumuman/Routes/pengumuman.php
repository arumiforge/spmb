<?php

declare(strict_types=1);

use App\Modules\Pengumuman\Http\Controllers\Staf\PengumumanController;
use App\Modules\Pengumuman\Http\Controllers\Staf\PengumumanTerbitController;
use App\Modules\Pengumuman\Providers\PengumumanServiceProvider;
use Illuminate\Support\Facades\Route;

/*
 * Staff pages of announcements (R17; D-124, D-156), inside the module group (`web`, `school`, `module:pengumuman`).
 * Writing needs `pengumuman.kelola`; approving, publishing and taking back also need `pengumuman.setujui`. The rules
 * are in App\Modules\Pengumuman\Announcements\Announcements.
 */
Route::middleware(['auth:web', 'can:'.PengumumanServiceProvider::MANAGE, 'lang:Pengumuman'])
    ->prefix('admin/pengumuman')
    ->whereNumber('announcement')
    ->group(static function (): void {
        Route::get('/', [PengumumanController::class, 'index'])->name('pengumuman.daftar');
        Route::get('tambah', [PengumumanController::class, 'create'])->name('pengumuman.tambah');
        Route::post('tambah', [PengumumanController::class, 'store'])->name('pengumuman.simpan');
        Route::post('pratinjau', [PengumumanController::class, 'preview'])->name('pengumuman.pratinjau');
        Route::get('{announcement}', [PengumumanController::class, 'show'])->name('pengumuman.lihat');
        Route::get('{announcement}/ubah', [PengumumanController::class, 'edit'])->name('pengumuman.ubah');
        Route::post('{announcement}/ubah', [PengumumanController::class, 'update'])->name('pengumuman.perbarui');
        Route::post('{announcement}/hapus', [PengumumanController::class, 'destroy'])->name('pengumuman.hapus');

        Route::middleware('can:'.PengumumanServiceProvider::APPROVE)->group(static function (): void {
            Route::post('{announcement}/setujui', [PengumumanTerbitController::class, 'approve'])->name('pengumuman.setujui');
            Route::post('{announcement}/terbitkan', [PengumumanTerbitController::class, 'publish'])->name('pengumuman.terbitkan');
            Route::post('{announcement}/kembalikan', [PengumumanTerbitController::class, 'giveBack'])->name('pengumuman.kembalikan');
        });
    });
