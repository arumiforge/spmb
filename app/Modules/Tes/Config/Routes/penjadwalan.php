<?php

use CodeIgniter\Router\RouteCollection;

/**
 * Routes of the scheduling pages (React since overhaul stage 9): automatic allocation, participants, the
 * schedule change log and one applicant's seat. Every route carries a permission filter.
 *
 * @var RouteCollection $routes
 */
$routes->group('', ['namespace' => 'Modules\Tes\Controllers'], static function (RouteCollection $routes): void {
    $atur      = ['filter' => 'permission:tes.atur'];
    $kehadiran = ['filter' => 'permission:tes.kehadiran'];

    // Automatic allocation: options + preview (GET), run after confirmation (POST).
    $routes->get('admin/tes/penjadwalan', 'Penjadwalan::index', ['as' => 'tes.penjadwalan'] + $atur);
    $routes->post('admin/tes/penjadwalan', 'Penjadwalan::run', ['as' => 'tes.penjadwalan.run'] + $atur);

    $routes->get('admin/tes/peserta', 'Peserta::index', ['as' => 'tes.peserta'] + $kehadiran);
    $routes->get('admin/tes/riwayat-jadwal', 'RiwayatJadwal::index', ['as' => 'tes.riwayat-jadwal'] + $kehadiran);

    // One applicant's seat: give, move, remove (Services\Scheduler).
    $routes->get('admin/pendaftar/(:num)/tes', 'JadwalPendaftar::index/$1', ['as' => 'tes.jadwal-pendaftar'] + $kehadiran);
    $routes->post('admin/pendaftar/(:num)/tes/beri', 'JadwalPendaftar::assign/$1', ['as' => 'tes.jadwal-pendaftar.assign'] + $kehadiran);
    $routes->post('admin/pendaftar/(:num)/tes/pindah', 'JadwalPendaftar::move/$1', ['as' => 'tes.jadwal-pendaftar.move'] + $kehadiran);
    $routes->post('admin/pendaftar/(:num)/tes/keluarkan', 'JadwalPendaftar::remove/$1', ['as' => 'tes.jadwal-pendaftar.remove'] + $kehadiran);
});
