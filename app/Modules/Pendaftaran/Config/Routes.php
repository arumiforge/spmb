<?php

use CodeIgniter\Router\RouteCollection;

/**
 * Routes of the Pendaftaran module. Indonesian slugs; every admin route carries a permission filter.
 *
 * Every page is a React page: settings (overhaul stage 4), /daftar (stage 5), /cek-status and the private
 * link (stage 6), the staff pages for registrations (stage 8). Other modules add routes under
 * admin/pendaftar/<id>/… (Berkas: documents, Kartu: card, Tes: test seat).
 *
 * @var RouteCollection $routes
 */

// Registration settings (overhaul stage 4): React pages, one controller each. Saving posts back to the
// page's own address; rows are changed at <id>, removed at <id>/hapus and moved up or down at <id>/urutan.
$routes->group('admin/pengaturan', ['namespace' => 'Modules\Pendaftaran\Controllers\Admin'], static function (RouteCollection $routes): void {
    $perm = ['filter' => 'permission:pengaturan.pendaftaran'];

    $routes->get('tahun-ajaran', 'TahunAjaran::index', ['as' => 'tahun-ajaran'] + $perm);
    $routes->post('tahun-ajaran', 'TahunAjaran::create', $perm);
    $routes->post('tahun-ajaran/(:num)', 'TahunAjaran::update/$1', ['as' => 'tahun-ajaran.ubah'] + $perm);
    $routes->post('tahun-ajaran/(:num)/jadikan-aktif', 'TahunAjaran::makeCurrent/$1', ['as' => 'tahun-ajaran.aktif'] + $perm);
    $routes->post('tahun-ajaran/(:num)/hapus', 'TahunAjaran::delete/$1', ['as' => 'tahun-ajaran.hapus'] + $perm);

    $routes->get('kelas', 'Kelas::index', ['as' => 'kelas'] + $perm);
    $routes->post('kelas', 'Kelas::create', $perm);
    $routes->post('kelas/(:num)', 'Kelas::update/$1', ['as' => 'kelas.ubah'] + $perm);
    $routes->post('kelas/(:num)/hapus', 'Kelas::delete/$1', ['as' => 'kelas.hapus'] + $perm);
    $routes->post('kelas/(:num)/urutan', 'Kelas::move/$1', ['as' => 'kelas.urutan'] + $perm);
    $routes->post('kelas/pernyataan', 'Pernyataan::create', ['as' => 'pernyataan.tambah'] + $perm);
    $routes->post('kelas/pernyataan/(:num)', 'Pernyataan::update/$1', ['as' => 'pernyataan.ubah'] + $perm);
    $routes->post('kelas/pernyataan/(:num)/hapus', 'Pernyataan::delete/$1', ['as' => 'pernyataan.hapus'] + $perm);
    $routes->post('kelas/pernyataan/(:num)/urutan', 'Pernyataan::move/$1', ['as' => 'pernyataan.urutan'] + $perm);

    // ?tahun=<academic_year_id> picks the year; the current year by default.
    $routes->get('gelombang', 'Gelombang::index', ['as' => 'gelombang'] + $perm);
    $routes->post('gelombang', 'Gelombang::create', $perm);
    $routes->post('gelombang/(:num)', 'Gelombang::update/$1', ['as' => 'gelombang.ubah'] + $perm);
    $routes->post('gelombang/(:num)/hapus', 'Gelombang::delete/$1', ['as' => 'gelombang.hapus'] + $perm);

    $routes->get('pendaftaran', 'Pengaturan::index', ['as' => 'pengaturan.pendaftaran'] + $perm);
    $routes->post('pendaftaran', 'Pengaturan::update', $perm);
});

// Staff pages for registrations (overhaul stage 8). List, export and detail live in Pendaftar; the backup
// form (D-119), corrections, class/wave/status changes and deletes in PendaftarForm. Every change posts and
// redirects back to the detail page.
$routes->group('admin/pendaftar', ['namespace' => 'Modules\Pendaftaran\Controllers\Admin'], static function (RouteCollection $routes): void {
    $view   = ['filter' => 'permission:pendaftar.view'];
    $edit   = ['filter' => 'permission:pendaftar.edit'];
    $create = ['filter' => 'permission:pendaftar.create'];

    $routes->get('/', 'Pendaftar::index', ['as' => 'pendaftar'] + $view);
    $routes->get('unduh', 'Pendaftar::export', ['as' => 'pendaftar.unduh', 'filter' => 'permission:pendaftar.export']);
    $routes->get('(:num)', 'Pendaftar::show/$1', ['as' => 'pendaftar.detail'] + $view);
    $routes->post('(:num)/tautan', 'Pendaftar::privateLink/$1', ['as' => 'pendaftar.tautan'] + $edit);
    $routes->post('(:num)/data-ganda', 'Pendaftar::reviewDuplicate/$1', ['as' => 'pendaftar.data-ganda'] + $edit);

    $routes->get('tambah', 'PendaftarForm::new', ['as' => 'pendaftar.tambah'] + $create);
    $routes->post('tambah', 'PendaftarForm::create', $create);
    $routes->get('(:num)/ubah', 'PendaftarForm::edit/$1', ['as' => 'pendaftar.ubah'] + $edit);
    $routes->post('(:num)/ubah', 'PendaftarForm::update/$1', $edit);
    $routes->post('(:num)/kelas', 'PendaftarForm::changeClass/$1', ['as' => 'pendaftar.kelas'] + $edit);
    $routes->post('(:num)/gelombang', 'PendaftarForm::changeWave/$1', ['as' => 'pendaftar.gelombang'] + $edit);
    $routes->post('(:num)/status', 'PendaftarForm::changeStatus/$1', ['as' => 'pendaftar.status'] + $edit);
    $routes->post('(:num)/hapus', 'PendaftarForm::delete/$1', ['as' => 'pendaftar.hapus', 'filter' => 'permission:pendaftar.delete']);
});

// Public registration (overhaul stage 5): React page, server-rendered. Files of the documents step are
// uploaded one by one as upload drafts of this visitor's form (D-118) before the form is sent.
$routes->group('daftar', ['namespace' => 'Modules\Pendaftaran\Controllers'], static function (RouteCollection $routes): void {
    $routes->get('/', 'Daftar::index', ['as' => 'daftar']);
    $routes->post('/', 'Daftar::submit');
    $routes->post('berkas', 'Daftar::upload', ['as' => 'daftar.berkas']);
    $routes->post('berkas/hapus', 'Daftar::removeUpload', ['as' => 'daftar.berkas.hapus']);
    $routes->get('selesai', 'Daftar::done', ['as' => 'daftar.selesai']);
});

// Applicant access without an account (overhaul stage 6, D-008): number + date of birth or the private link
// open the status page for this browser session. The card PDF (/cek-status/kartu) belongs to Kartu.
$routes->group('', ['namespace' => 'Modules\Pendaftaran\Controllers'], static function (RouteCollection $routes): void {
    $routes->get('cek-status', 'CekStatus::index', ['as' => 'cek-status']);
    $routes->post('cek-status', 'CekStatus::check');
    $routes->get('cek-status/data', 'CekStatus::show', ['as' => 'cek-status.data']);
    $routes->get('cek-status/ubah', 'CekStatus::edit', ['as' => 'cek-status.ubah']);
    $routes->post('cek-status/ubah', 'CekStatus::update');
    $routes->post('cek-status/berkas', 'CekStatus::upload', ['as' => 'cek-status.berkas']);
    $routes->post('cek-status/keluar', 'CekStatus::signOut', ['as' => 'cek-status.keluar']);
    $routes->get('tautan/([A-Za-z0-9_-]+)', 'CekStatus::link/$1', ['as' => 'tautan']);
});
