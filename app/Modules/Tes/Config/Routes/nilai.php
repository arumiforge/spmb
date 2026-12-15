<?php

use CodeIgniter\Router\RouteCollection;

/**
 * Routes of score entry (overhaul stage 12, D-123): Pengaturan → Komponen Nilai (nilai.atur: Admin Sekolah,
 * Super Admin) and Isi Nilai with one session's score sheet (nilai.input: also Panitia and Petugas Tes, D-130).
 * Approval and publishing are in nilai-persetujuan.php.
 *
 * @var RouteCollection $routes
 */
$routes->group('', ['namespace' => 'Modules\Tes\Controllers'], static function (RouteCollection $routes): void {
    $atur  = ['filter' => 'permission:nilai.atur'];
    $input = ['filter' => 'permission:nilai.input'];

    // Komponen Nilai (settings)
    $routes->get('admin/pengaturan/nilai', 'NilaiKomponen::index', ['as' => 'tes.nilai.komponen'] + $atur);
    $routes->post('admin/pengaturan/nilai/tambah', 'NilaiKomponen::create', ['as' => 'tes.nilai.komponen.tambah'] + $atur);
    $routes->post('admin/pengaturan/nilai/urutkan', 'NilaiKomponen::reorder', ['as' => 'tes.nilai.komponen.urutkan'] + $atur);
    $routes->post('admin/pengaturan/nilai/(:num)/ubah', 'NilaiKomponen::update/$1', ['as' => 'tes.nilai.komponen.ubah'] + $atur);
    $routes->post('admin/pengaturan/nilai/(:num)/aktif', 'NilaiKomponen::toggle/$1', ['as' => 'tes.nilai.komponen.aktif'] + $atur);
    $routes->post('admin/pengaturan/nilai/(:num)/hapus', 'NilaiKomponen::delete/$1', ['as' => 'tes.nilai.komponen.hapus'] + $atur);

    // Isi Nilai
    $routes->get('admin/tes/nilai', 'Nilai::index', ['as' => 'tes.nilai'] + $input);
    $routes->get('admin/tes/nilai/sesi/(:num)', 'NilaiSesi::show/$1', ['as' => 'tes.nilai.sesi'] + $input);
    $routes->post('admin/tes/nilai/sesi/(:num)/simpan', 'NilaiSesi::save/$1', ['as' => 'tes.nilai.simpan'] + $input);
    $routes->get('admin/tes/nilai/riwayat/(:num)', 'NilaiSesi::history/$1', ['as' => 'tes.nilai.riwayat'] + $input);
});
