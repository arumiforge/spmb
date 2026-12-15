<?php

use CodeIgniter\Router\RouteCollection;

/**
 * Routes of the announcements package (overhaul stage 13, D-124, D-156). Admin: the list per academic year, write
 * and edit (pengumuman.kelola), approve with a publish time, return to draft and publish now (pengumuman.setujui).
 * Public: /pengumuman and /pengumuman/<slug> (also /en/… and /ar/…), visible announcements only. The module's
 * routes are not loaded while it is switched off (D-147), so every page then answers 404.
 *
 * @var RouteCollection $routes
 */
$routes->group('admin/pengumuman', ['namespace' => 'Modules\Pengumuman\Controllers'], static function (RouteCollection $routes): void {
    $writer   = ['filter' => 'permission:pengumuman.kelola'];
    $approver = ['filter' => 'permission:pengumuman.setujui'];

    $routes->get('/', 'Pengumuman::index', ['as' => 'pengumuman.admin'] + $writer);
    $routes->get('tambah', 'PengumumanForm::new', ['as' => 'pengumuman.tambah'] + $writer);
    $routes->post('tambah', 'PengumumanForm::create', $writer);
    $routes->get('(:num)', 'Pengumuman::show/$1', ['as' => 'pengumuman.lihat'] + $writer);
    $routes->get('(:num)/ubah', 'PengumumanForm::edit/$1', ['as' => 'pengumuman.ubah'] + $writer);
    $routes->post('(:num)/ubah', 'PengumumanForm::update/$1', $writer);
    $routes->post('(:num)/hapus', 'Pengumuman::delete/$1', ['as' => 'pengumuman.hapus'] + $writer);

    $routes->post('(:num)/setujui', 'PengumumanPersetujuan::approve/$1', ['as' => 'pengumuman.setujui'] + $approver);
    $routes->post('(:num)/kembalikan', 'PengumumanPersetujuan::returnToDraft/$1', ['as' => 'pengumuman.kembalikan'] + $approver);
    $routes->post('(:num)/terbitkan', 'PengumumanPersetujuan::publishNow/$1', ['as' => 'pengumuman.terbitkan'] + $approver);
});

$routes->get('pengumuman', '\Modules\Pengumuman\Controllers\Publik\Pengumuman::index', ['as' => 'pengumuman.publik']);
$routes->get('pengumuman/(:segment)', '\Modules\Pengumuman\Controllers\Publik\Pengumuman::show/$1', ['as' => 'pengumuman.publik.detail']);
