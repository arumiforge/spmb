<?php

use CodeIgniter\Router\RouteCollection;

/**
 * Routes of the re-registration desk (overhaul stage 15, package a1): the lookup by number or card QR, the
 * workspace of one registration ((:num) = registration id), its status actions and the paper originals.
 * daftar-ulang.proses (Admin Sekolah, Panitia, Super Admin) for everything; reopening needs daftar-ulang.setujui
 * (Admin Sekolah, Super Admin), and confirming despite blockers checks it in the service.
 *
 * @var RouteCollection $routes
 */
$routes->group('admin/daftar-ulang', ['namespace' => 'Modules\DaftarUlang\Controllers'], static function (RouteCollection $routes): void {
    $proses  = ['filter' => 'permission:daftar-ulang.proses'];
    $setujui = ['filter' => 'permission:daftar-ulang.setujui'];

    $routes->get('/', 'Cari::index', ['as' => 'daftar-ulang'] + $proses);
    $routes->post('cari', 'Cari::find', ['as' => 'daftar-ulang.cari'] + $proses);

    $routes->get('(:num)', 'Workspace::show/$1', ['as' => 'daftar-ulang.workspace'] + $proses);
    $routes->post('(:num)/mulai', 'WorkspaceAksi::start/$1', ['as' => 'daftar-ulang.mulai'] + $proses);
    $routes->post('(:num)/konfirmasi', 'WorkspaceAksi::confirm/$1', ['as' => 'daftar-ulang.konfirmasi'] + $proses);
    $routes->post('(:num)/mundur', 'WorkspaceAksi::withdraw/$1', ['as' => 'daftar-ulang.mundur'] + $proses);
    $routes->post('(:num)/batal', 'WorkspaceAksi::cancel/$1', ['as' => 'daftar-ulang.batal'] + $proses);
    $routes->post('(:num)/buka', 'WorkspaceAksi::reopen/$1', ['as' => 'daftar-ulang.buka'] + $setujui);
    $routes->post('(:num)/catatan', 'WorkspaceAksi::notes/$1', ['as' => 'daftar-ulang.catatan'] + $proses);

    $routes->post('(:num)/berkas/(:num)/terima', 'BerkasAsli::receive/$1/$2', ['as' => 'daftar-ulang.berkas.terima'] + $proses);
    $routes->post('(:num)/berkas/(:num)/kembalikan', 'BerkasAsli::giveBack/$1/$2', ['as' => 'daftar-ulang.berkas.kembalikan'] + $proses);
    $routes->post('(:num)/berkas/(:num)/batalkan', 'BerkasAsli::clear/$1/$2', ['as' => 'daftar-ulang.berkas.batalkan'] + $proses);
    $routes->post('(:num)/berkas/(:num)/catatan', 'BerkasAsli::note/$1/$2', ['as' => 'daftar-ulang.berkas.catatan'] + $proses);
});
