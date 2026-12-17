<?php

use CodeIgniter\Router\RouteCollection;

/**
 * Routes of package a1 of the Pesan module (overhaul stage 14, D-157, D-158): Templat Pesan (pesan.atur: Admin
 * Sekolah and Super Admin), Layanan WhatsApp (sistem.modul: Super Admin only) and Fonnte's public status
 * webhook, whose secret is the last segment (CSRF exempt in Config\Filters: pesan/webhook/*).
 *
 * @var RouteCollection $routes
 */
$routes->group('admin/pengaturan', ['namespace' => 'Modules\Pesan\Controllers'], static function (RouteCollection $routes): void {
    $atur  = ['filter' => 'permission:pesan.atur'];
    $super = ['filter' => 'permission:sistem.modul'];

    $routes->get('templat-pesan', 'TemplatPesan::index', ['as' => 'pesan.templat'] + $atur);
    $routes->get('templat-pesan/tambah', 'TemplatPesan::new', ['as' => 'pesan.templat.tambah'] + $atur);
    $routes->post('templat-pesan/tambah', 'TemplatPesan::create', $atur);
    $routes->get('templat-pesan/(:num)/ubah', 'TemplatPesan::edit/$1', ['as' => 'pesan.templat.ubah'] + $atur);
    $routes->post('templat-pesan/(:num)/ubah', 'TemplatPesan::update/$1', $atur);
    $routes->post('templat-pesan/(:num)/aktifkan', 'TemplatPesan::toggle/$1', ['as' => 'pesan.templat.aktifkan'] + $atur);
    $routes->post('templat-pesan/(:num)/hapus', 'TemplatPesan::delete/$1', ['as' => 'pesan.templat.hapus'] + $atur);

    $routes->get('layanan-whatsapp', 'LayananWhatsApp::index', ['as' => 'pesan.layanan'] + $super);
    $routes->post('layanan-whatsapp', 'LayananWhatsApp::update', $super);
    $routes->post('layanan-whatsapp/hapus-token', 'LayananWhatsApp::removeToken', ['as' => 'pesan.layanan.hapus-token'] + $super);
    $routes->post('layanan-whatsapp/alamat-baru', 'LayananWhatsApp::rotate', ['as' => 'pesan.layanan.alamat-baru'] + $super);
    $routes->post('layanan-whatsapp/kirim-uji', 'LayananWhatsApp::test', ['as' => 'pesan.layanan.kirim-uji'] + $super);
});

$routes->post('pesan/webhook/fonnte/(:segment)', '\Modules\Pesan\Controllers\Webhook::fonnte/$1', ['as' => 'pesan.webhook.fonnte']);
