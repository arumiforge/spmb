<?php

use CodeIgniter\Router\RouteCollection;

/**
 * Routes of Hasil Seleksi (overhaul stage 13, D-124, D-156): the list with decisions (pengumuman.kelola),
 * approve, reopen and attach to a result announcement (pengumuman.setujui), and the outcome settings
 * (pengumuman.setujui). Admin Sekolah and Super Admin hold both permissions; Panitia neither (D-130).
 *
 * @var RouteCollection $routes
 */
$routes->group('', ['namespace' => 'Modules\Pengumuman\Controllers'], static function (RouteCollection $routes): void {
    $writer   = ['filter' => 'permission:pengumuman.kelola'];
    $approver = ['filter' => 'permission:pengumuman.setujui'];

    $routes->get('admin/hasil-seleksi', 'HasilSeleksi::index', ['as' => 'hasil-seleksi'] + $writer);
    $routes->post('admin/hasil-seleksi/tetapkan', 'HasilSeleksiAksi::decide', ['as' => 'hasil-seleksi.tetapkan'] + $writer);
    $routes->post('admin/hasil-seleksi/setujui', 'HasilSeleksiAksi::approve', ['as' => 'hasil-seleksi.setujui'] + $approver);
    $routes->post('admin/hasil-seleksi/buka', 'HasilSeleksiAksi::reopen', ['as' => 'hasil-seleksi.buka'] + $approver);
    $routes->post('admin/hasil-seleksi/masukkan', 'HasilSeleksiAksi::attach', ['as' => 'hasil-seleksi.masukkan'] + $approver);

    $routes->get('admin/pengaturan/hasil-seleksi', 'PengaturanHasil::index', ['as' => 'hasil-seleksi.pengaturan'] + $approver);
    $routes->post('admin/pengaturan/hasil-seleksi', 'PengaturanHasil::update', $approver);
});
