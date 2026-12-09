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

// Review queue, staff upload and the applicant's own documents return with the React pages (overhaul
// stages 5 and 8); until then they show the "sedang diperbarui" page.
$routes->get('admin/berkas', '\App\Controllers\Diperbarui::index', ['as' => 'berkas.antrean', 'filter' => 'permission:pendaftar.verifikasi']);

// Example file of a document type ("Unduh contoh"); public, applicants have no account.
$routes->get('berkas/contoh/([a-z0-9_-]+)', '\Modules\Berkas\Controllers\Contoh::download/$1', ['as' => 'berkas.contoh']);
