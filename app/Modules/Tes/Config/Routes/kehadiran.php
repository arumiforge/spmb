<?php

use CodeIgniter\Router\RouteCollection;

/**
 * Routes of work package C (kehadiran), docs/phase-3-plan.md. Owned by package C.
 * Attendance, card scanning, the attendance sheet PDF.
 *
 * @var RouteCollection $routes
 */
$routes->group('', ['namespace' => 'Modules\Tes\Controllers'], static function (RouteCollection $routes): void {
    $staff = ['filter' => 'permission:tes.kehadiran'];

    // Attendance pages return with the React Tes pages (overhaul stage 9).
    $routes->get('admin/tes/kehadiran', '\App\Controllers\Diperbarui::index', ['as' => 'tes.kehadiran'] + $staff);
    $routes->get('admin/tes/kehadiran/sesi/(:num)', '\App\Controllers\Diperbarui::index', ['as' => 'tes.kehadiran.sesi'] + $staff);
    $routes->get('admin/tes/sesi/(:num)/daftar-hadir', 'DaftarHadir::show/$1', ['as' => 'tes.daftarHadir'] + $staff);
});
