<?php

use CodeIgniter\Router\RouteCollection;

/**
 * Routes of test attendance (FR-TEST-03, D-061): the session list, finding a participant, one session's
 * roster with card scanning, recording, "mark the rest absent", moving a walk-in here, and the attendance
 * sheet PDF. Everything needs tes.kehadiran (Admin Sekolah, Panitia, Petugas Tes; D-130).
 *
 * @var RouteCollection $routes
 */
$routes->group('', ['namespace' => 'Modules\Tes\Controllers'], static function (RouteCollection $routes): void {
    $staff = ['filter' => 'permission:tes.kehadiran'];

    $routes->get('admin/tes/kehadiran', 'Kehadiran::index', ['as' => 'tes.kehadiran'] + $staff);
    $routes->post('admin/tes/kehadiran/cari', 'Kehadiran::find', ['as' => 'tes.kehadiran.cari'] + $staff);

    $routes->get('admin/tes/kehadiran/sesi/(:num)', 'KehadiranSesi::show/$1', ['as' => 'tes.kehadiran.sesi'] + $staff);
    $routes->post('admin/tes/kehadiran/sesi/(:num)/pindai', 'KehadiranSesi::scan/$1', ['as' => 'tes.kehadiran.pindai'] + $staff);
    $routes->post('admin/tes/kehadiran/sesi/(:num)/catat', 'KehadiranSesi::record/$1', ['as' => 'tes.kehadiran.catat'] + $staff);
    $routes->post('admin/tes/kehadiran/sesi/(:num)/sisa', 'KehadiranSesi::remaining/$1', ['as' => 'tes.kehadiran.sisa'] + $staff);
    $routes->post('admin/tes/kehadiran/sesi/(:num)/pindahkan', 'KehadiranSesi::move/$1', ['as' => 'tes.kehadiran.pindah'] + $staff);

    // Read-only card photo for the face check while scanning (the Berkas file route needs pendaftar.view).
    $routes->get('admin/tes/kehadiran/foto/(:num)', 'KehadiranSesi::photo/$1', ['as' => 'tes.kehadiran.foto'] + $staff);

    $routes->get('admin/tes/sesi/(:num)/daftar-hadir', 'DaftarHadir::show/$1', ['as' => 'tes.daftarHadir'] + $staff);
});
