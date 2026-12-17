<?php

use CodeIgniter\Router\RouteCollection;

/**
 * Kirim Pesan and Riwayat Pesan (overhaul stage 14, package a2; D-125, D-158). Permission pesan.kirim: Admin
 * Sekolah, Super Admin and Panitia (D-130).
 *
 * @var RouteCollection $routes
 */
$routes->group('', ['namespace' => 'Modules\Pesan\Controllers'], static function (RouteCollection $routes): void {
    $send = ['filter' => 'permission:pesan.kirim'];

    $routes->get('admin/pesan', 'KirimPesan::index', ['as' => 'kirim-pesan'] + $send);
    $routes->post('admin/pesan', 'KirimPesan::send', ['as' => 'kirim-pesan.simpan'] + $send);
    $routes->post('admin/pesan/(:num)/kirim-ulang', 'RiwayatPesan::retry/$1', ['as' => 'riwayat-pesan.ulang'] + $send);

    $routes->get('admin/pesan/riwayat', 'RiwayatPesan::index', ['as' => 'riwayat-pesan'] + $send);
    $routes->get('admin/pesan/riwayat/(:num)', 'RiwayatPesan::show/$1', ['as' => 'riwayat-pesan.detail'] + $send);
    $routes->post('admin/pesan/riwayat/(:num)/kirim-ulang', 'RiwayatPesan::retryBatch/$1', ['as' => 'riwayat-pesan.ulang-semua'] + $send);
    $routes->post('admin/pesan/riwayat/(:num)/batalkan', 'RiwayatPesan::cancel/$1', ['as' => 'riwayat-pesan.batalkan'] + $send);
});
