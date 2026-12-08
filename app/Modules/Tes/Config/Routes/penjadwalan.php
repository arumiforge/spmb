<?php

use CodeIgniter\Router\RouteCollection;

/**
 * Routes of work package B (penjadwalan), docs/phase-3-plan.md. Owned by package B.
 *
 * @var RouteCollection $routes
 */
$routes->group('', ['namespace' => 'Modules\Tes\Controllers'], static function (RouteCollection $routes): void {
    $atur      = ['filter' => 'permission:tes.atur'];
    $kehadiran = ['filter' => 'permission:tes.kehadiran'];

    // Automatic allocation: form + preview (GET), run after confirmation (POST).
    $routes->get('admin/tes/penjadwalan', 'Penjadwalan::index', ['as' => 'tes.penjadwalan'] + $atur);
    $routes->post('admin/tes/penjadwalan', 'Penjadwalan::run', $atur);

    // Participants and one applicant's seat return with the React Tes pages (overhaul stage 9).
    $routes->get('admin/tes/peserta', '\App\Controllers\Diperbarui::index', ['as' => 'tes.peserta'] + $kehadiran);
    $routes->get('admin/tes/riwayat-jadwal', 'RiwayatJadwal::index', ['as' => 'tes.riwayat-jadwal'] + $kehadiran);

    $routes->get('admin/pendaftar/(:num)/tes', '\App\Controllers\Diperbarui::index', ['as' => 'tes.jadwal-pendaftar'] + $kehadiran);
});
