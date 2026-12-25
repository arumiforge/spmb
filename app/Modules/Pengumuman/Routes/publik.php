<?php

declare(strict_types=1);

use App\Http\Frontend\PublicRoute;
use App\Modules\Pengumuman\Http\Controllers\Publik\PengumumanController;
use App\Modules\Pengumuman\Http\Controllers\Publik\PengumumanDetailController;
use App\Modules\Pengumuman\Providers\PengumumanServiceProvider;

/*
 * Public announcements in Indonesian, English (/en) and Arabic (/ar), server-side rendered (D-109). Loaded behind
 * ['web', 'school', 'module:pengumuman'].
 */
PublicRoute::get('pengumuman', PengumumanController::class, PengumumanServiceProvider::PUBLIC_LIST, ['lang:Situs,PengumumanPublik']);
PublicRoute::get('pengumuman/{slug}', PengumumanDetailController::class, PengumumanServiceProvider::PUBLIC_DETAIL, ['lang:Situs,PengumumanPublik']);
