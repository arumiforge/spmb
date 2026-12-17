<?php

use CodeIgniter\Router\RouteCollection;

/**
 * Routes of Data Daftar Ulang (overhaul stage 15, package a3, D-160): the list of children who may re-register
 * and its Excel download, both with daftar-ulang.view (Admin Sekolah, Panitia, Pimpinan, Super Admin). Declared
 * before the `(:num)` workspace routes so `data` is never read as an id.
 *
 * @var RouteCollection $routes
 */
$routes->group('', ['namespace' => 'Modules\DaftarUlang\Controllers'], static function (RouteCollection $routes): void {
    $view = ['filter' => 'permission:daftar-ulang.view'];

    $routes->get('admin/daftar-ulang/data', 'Data::index', ['as' => 'daftar-ulang.data'] + $view);
    $routes->get('admin/daftar-ulang/data/unduh', 'DataUnduh::index', ['as' => 'daftar-ulang.data.unduh'] + $view);
});
