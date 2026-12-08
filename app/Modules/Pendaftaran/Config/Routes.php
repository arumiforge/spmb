<?php

use CodeIgniter\Router\RouteCollection;

/**
 * Routes of the Pendaftaran module. Indonesian slugs; every admin route carries a permission filter.
 *
 * Overhaul stage 3: the old PHP pages are gone with the old tables. The routes keep their names (links
 * and menus still work) and show the "sedang diperbarui" page until the React pages arrive: settings,
 * years, classes and waves in stage 4, /daftar in stage 5, /cek-status and the private link in stage 6,
 * the staff pages in stage 8 (docs/overhaul-plan.md section 4).
 *
 * @var RouteCollection $routes
 */
$updating = '\App\Controllers\Diperbarui::index';

$routes->group('admin/pengaturan', static function (RouteCollection $routes) use ($updating): void {
    $perm = ['filter' => 'permission:pengaturan.pendaftaran'];

    $routes->get('gelombang', $updating, ['as' => 'gelombang'] + $perm);
    $routes->get('pendaftaran', $updating, ['as' => 'pengaturan.pendaftaran'] + $perm);
});

$routes->group('admin/pendaftar', static function (RouteCollection $routes) use ($updating): void {
    $routes->get('/', $updating, ['as' => 'pendaftar', 'filter' => 'permission:pendaftar.view']);
    $routes->get('tambah', $updating, ['as' => 'pendaftar.tambah', 'filter' => 'permission:pendaftar.create']);
    $routes->get('(:num)', $updating, ['as' => 'pendaftar.detail', 'filter' => 'permission:pendaftar.view']);
});

$routes->get('daftar', $updating, ['as' => 'daftar']);
$routes->get('daftar/selesai', $updating, ['as' => 'daftar.selesai']);
$routes->get('cek-status', $updating, ['as' => 'cek-status']);
$routes->get('cek-status/data', $updating, ['as' => 'cek-status.data']);
$routes->get('tautan/(:segment)', $updating, ['as' => 'tautan']);
