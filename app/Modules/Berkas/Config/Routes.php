<?php

use CodeIgniter\Router\RouteCollection;

/**
 * Routes of the Berkas module. Indonesian slugs; every admin route carries a
 * permission filter. The URLs are listed in docs/phase-2-plan.md.
 * /berkas/contoh/<code> (example files) is open to everyone. The settings pages (list, add and edit
 * forms) are React pages (Berkas/Pengaturan, Berkas/JenisBerkas); moves and deletes post here too.
 *
 * @var RouteCollection $routes
 */
$routes->group('admin/pengaturan/berkas', ['namespace' => 'Modules\Berkas\Controllers'], static function ($routes): void {
    $routes->get('/', 'Pengaturan::index', ['as' => 'berkas.pengaturan', 'filter' => 'permission:pengaturan.pendaftaran']);
    $routes->post('/', 'Pengaturan::updateSettings', ['filter' => 'permission:pengaturan.pendaftaran']);
    $routes->get('tambah', 'Pengaturan::new', ['as' => 'berkas.jenis.tambah', 'filter' => 'permission:pengaturan.pendaftaran']);
    $routes->post('tambah', 'Pengaturan::create', ['filter' => 'permission:pengaturan.pendaftaran']);
    $routes->get('(:num)/ubah', 'Pengaturan::edit/$1', ['as' => 'berkas.jenis.ubah', 'filter' => 'permission:pengaturan.pendaftaran']);
    $routes->post('(:num)/ubah', 'Pengaturan::update/$1', ['filter' => 'permission:pengaturan.pendaftaran']);
    $routes->post('(:num)/pindah', 'Pengaturan::move/$1', ['as' => 'berkas.jenis.pindah', 'filter' => 'permission:pengaturan.pendaftaran']);
    $routes->post('(:num)/hapus', 'Pengaturan::delete/$1', ['as' => 'berkas.jenis.hapus', 'filter' => 'permission:pengaturan.pendaftaran']);
    $routes->get('(:num)/contoh', 'Pengaturan::template/$1', ['as' => 'berkas.jenis.contoh', 'filter' => 'permission:pengaturan.pendaftaran']);
});

// Staff review (overhaul stage 8, D-118): the upload queue, the file viewer, the check of an upload, the
// receipt of a paper document and an upload by staff on the applicant's behalf. <doc> is a
// student_documents id; <id>/<type> a registration id and a document type id.
$routes->group('', ['namespace' => 'Modules\Berkas\Controllers'], static function (RouteCollection $routes): void {
    $routes->get('admin/berkas', 'Periksa::index', ['as' => 'berkas.antrean', 'filter' => 'permission:pendaftar.verifikasi']);
    $routes->get('admin/berkas/(:num)/lihat', 'Periksa::file/$1', ['as' => 'berkas.lihat', 'filter' => 'permission:pendaftar.view']);
    $routes->post('admin/berkas/(:num)/periksa', 'Periksa::verify/$1', ['as' => 'berkas.periksa', 'filter' => 'permission:pendaftar.verifikasi']);
    $routes->post('admin/pendaftar/(:num)/berkas/(:num)/terima', 'Periksa::receivePaper/$1/$2', ['as' => 'berkas.terima-kertas', 'filter' => 'permission:pendaftar.verifikasi']);
    $routes->post('admin/pendaftar/(:num)/berkas/(:num)/unggah', 'Periksa::upload/$1/$2', ['as' => 'berkas.unggah-petugas', 'filter' => 'permission:pendaftar.edit']);
});

// Example file of a document type ("Unduh contoh"); public, applicants have no account.
$routes->get('berkas/contoh/([a-z0-9_-]+)', '\Modules\Berkas\Controllers\Contoh::download/$1', ['as' => 'berkas.contoh']);
