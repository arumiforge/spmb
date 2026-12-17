<?php

use CodeIgniter\Router\RouteCollection;

/**
 * Routes of package a2 (overhaul stage 15, D-126, D-161): the interview writes of the workspace's Wawancara tab
 * (wawancara.edit, a per-user permission in no role), the interview exception (daftar-ulang.setujui; the button
 * is on the workspace summary), the PDF proof of re-registration (daftar-ulang.proses) and Pengaturan → Wawancara
 * (pengaturan.pendaftaran). (:num) is the registration id.
 *
 * @var RouteCollection $routes
 */
$routes->group('admin', ['namespace' => 'Modules\DaftarUlang\Controllers'], static function (RouteCollection $routes): void {
    $interviewer = ['filter' => 'permission:wawancara.edit'];

    $routes->post('daftar-ulang/(:num)/wawancara', 'Wawancara::save/$1', ['as' => 'daftar-ulang.wawancara'] + $interviewer);
    $routes->post('daftar-ulang/(:num)/wawancara/selesai', 'Wawancara::finish/$1', ['as' => 'daftar-ulang.wawancara.selesai'] + $interviewer);
    $routes->post('daftar-ulang/(:num)/wawancara/buka', 'Wawancara::reopen/$1', ['as' => 'daftar-ulang.wawancara.buka'] + $interviewer);
    $routes->post('daftar-ulang/(:num)/wawancara/pengecualian', 'Wawancara::exception/$1', ['as' => 'daftar-ulang.wawancara.pengecualian', 'filter' => 'permission:daftar-ulang.setujui']);

    $routes->get('daftar-ulang/(:num)/bukti', 'Bukti::show/$1', ['as' => 'daftar-ulang.bukti', 'filter' => 'permission:daftar-ulang.proses']);

    $routes->get('pengaturan/wawancara', 'PengaturanWawancara::index', ['as' => 'daftar-ulang.pengaturan-wawancara', 'filter' => 'permission:pengaturan.pendaftaran']);
    $routes->post('pengaturan/wawancara', 'PengaturanWawancara::update', ['filter' => 'permission:pengaturan.pendaftaran']);
});
