<?php

declare(strict_types=1);

use App\Http\Frontend\PublicRoute;
use App\Modules\Kartu\Http\Controllers\PeriksaController;
use App\Modules\Kartu\Http\Controllers\UnduhController;
use App\Modules\Pendaftaran\Applicant\Http\Middleware\EnsureApplicantSession;

/*
 * Public card routes (D-246, D-247), in the three public languages, inside the module group (`web`, `school`,
 * `module:kartu`). The token is a plain string: the school is only known after the bindings run.
 */
PublicRoute::get('cek-status/kartu', UnduhController::class, 'cek-status.kartu', [EnsureApplicantSession::class, 'lang:Kartu']);
PublicRoute::get('kartu/{token}', PeriksaController::class, 'kartu.periksa', ['lang:KartuPeriksa', 'throttle:30,1,kartu-periksa']);
