<?php

declare(strict_types=1);

use App\Http\Frontend\PublicRoute;
use App\Modules\Pendaftaran\Applicant\Corrections\CorrectionController;
use App\Modules\Pendaftaran\Applicant\Http\Middleware\EnsureApplicantSession;
use App\Modules\Pendaftaran\Applicant\Status\StatusController;
use App\Modules\Pendaftaran\Applicant\Uploads\UploadController;
use Illuminate\Support\Facades\Route;

/*
 * The applicant's status page, corrections and uploads (D-246). Loaded by Routes/public.php behind ['web', 'school'];
 * every route needs an applicant session (EnsureApplicantSession), which names the one registration it may read or
 * change: no route takes a registration id. Per-IP limits; the cache store is per school, so are the counters.
 */
PublicRoute::get('cek-status/data', StatusController::class, 'cek-status.data', [
    EnsureApplicantSession::class,
    'lang:PendaftaranStatusData',
    'throttle:60,1,cek-status-data',
]);

PublicRoute::get('cek-status/ubah', [CorrectionController::class, 'edit'], 'cek-status.ubah', [
    EnsureApplicantSession::class,
    'lang:PendaftaranStatusData',
    'throttle:60,1,cek-status-ubah',
]);

Route::put('cek-status/ubah', [CorrectionController::class, 'update'])
    ->middleware([EnsureApplicantSession::class, 'throttle:30,1,cek-status-ubah-simpan'])
    ->name('cek-status.ubah.simpan');

Route::post('cek-status/berkas/{documentType}', UploadController::class)
    ->middleware([EnsureApplicantSession::class, 'throttle:20,1,cek-status-berkas'])
    ->where('documentType', '[0-9]+')
    ->name('cek-status.berkas');
