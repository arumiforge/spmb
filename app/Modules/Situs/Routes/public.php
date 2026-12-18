<?php

declare(strict_types=1);

use App\Http\Frontend\PublicRoute;
use App\Modules\Situs\Http\Controllers\JadwalController;
use App\Modules\Situs\Http\Controllers\PanduanPendaftaranController;
use App\Modules\Situs\Http\Controllers\PersyaratanController;
use App\Modules\Situs\Http\Controllers\TanyaJawabController;

/*
 * Public pages of Situs in Indonesian, English (/en) and Arabic (/ar), server-side rendered (D-109, D-235). Loaded
 * behind ['web', 'school', 'module:situs'] (SitusServiceProvider): 404 when Situs is off. The home page (`beranda`)
 * is in routes/web.php because it stays on when Situs is off.
 */
PublicRoute::get('persyaratan', PersyaratanController::class, 'situs.persyaratan', ['lang:Situs,SitusPersyaratan']);
PublicRoute::get('jadwal', JadwalController::class, 'situs.jadwal', ['lang:Situs,SitusJadwal']);
PublicRoute::get('tanya-jawab', TanyaJawabController::class, 'situs.tanya-jawab', ['lang:Situs,SitusTanyaJawab']);
PublicRoute::get('panduan-pendaftaran', PanduanPendaftaranController::class, 'situs.panduan', ['lang:Situs,SitusPanduan']);
