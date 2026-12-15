<?php

use CodeIgniter\Router\RouteCollection;

/**
 * Routes of Persetujuan Nilai (overhaul stage 12, D-123): the session list, one session's read-only score
 * roster, approve, announce, reopen with a reason and the committee note. Everything needs nilai.setujui
 * (Admin Sekolah and Super Admin, D-130); Panitia and Petugas Tes only enter scores (nilai.input).
 *
 * @var RouteCollection $routes
 */
$routes->group('', ['namespace' => 'Modules\Tes\Controllers'], static function (RouteCollection $routes): void {
    $approver = ['filter' => 'permission:nilai.setujui'];

    $routes->get('admin/tes/nilai/persetujuan', 'NilaiPersetujuan::index', ['as' => 'tes.nilai.persetujuan'] + $approver);

    $routes->get('admin/tes/nilai/persetujuan/sesi/(:num)', 'NilaiPersetujuanSesi::show/$1', ['as' => 'tes.nilai.persetujuan.sesi'] + $approver);
    $routes->post('admin/tes/nilai/persetujuan/sesi/(:num)/setujui', 'NilaiPersetujuanSesi::approve/$1', ['as' => 'tes.nilai.persetujuan.setujui'] + $approver);
    $routes->post('admin/tes/nilai/persetujuan/sesi/(:num)/umumkan', 'NilaiPersetujuanSesi::publish/$1', ['as' => 'tes.nilai.persetujuan.umumkan'] + $approver);
    $routes->post('admin/tes/nilai/persetujuan/sesi/(:num)/buka', 'NilaiPersetujuanSesi::reopen/$1', ['as' => 'tes.nilai.persetujuan.buka'] + $approver);
    $routes->post('admin/tes/nilai/persetujuan/sesi/(:num)/catatan', 'NilaiPersetujuanSesi::note/$1', ['as' => 'tes.nilai.persetujuan.catatan'] + $approver);
});
