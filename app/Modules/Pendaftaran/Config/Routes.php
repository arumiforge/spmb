<?php

use CodeIgniter\Router\RouteCollection;

/**
 * Routes of the Pendaftaran module. Indonesian slugs; every admin route carries a permission filter.
 *
 * Overhaul stage 3: the old PHP pages are gone with the old tables. The routes keep their names (links
 * and menus still work) and show the "sedang diperbarui" page until the React pages arrive (the settings
 * came back in stage 4, /daftar in stage 5, /cek-status and the private link in stage 6): the staff
 * pages in stage 8 (docs/overhaul-plan.md section 4).
 *
 * @var RouteCollection $routes
 */
$updating = '\App\Controllers\Diperbarui::index';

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

$routes->group('admin/pendaftar', static function (RouteCollection $routes) use ($updating): void {
    $routes->get('/', $updating, ['as' => 'pendaftar', 'filter' => 'permission:pendaftar.view']);
    $routes->get('tambah', $updating, ['as' => 'pendaftar.tambah', 'filter' => 'permission:pendaftar.create']);
    $routes->get('(:num)', $updating, ['as' => 'pendaftar.detail', 'filter' => 'permission:pendaftar.view']);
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
