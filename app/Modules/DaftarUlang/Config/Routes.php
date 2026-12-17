<?php

use CodeIgniter\Router\RouteCollection;

/**
 * Routes of the DaftarUlang module (overhaul stage 15). Each work package owns one file in Config/Routes/:
 * `daftar-ulang.php` (lookup, workspace, statuses, exceptions, paper originals), `wawancara.php` (interview tab,
 * proof PDF, interview list settings) and `data.php` (lists, XLSX export). Indonesian slugs; every admin route
 * carries a permission filter. Fixed segments (`data`, `cari`) are declared before `(:num)` ones.
 *
 * @var RouteCollection $routes
 */
foreach (['data', 'daftar-ulang', 'wawancara'] as $package) {
    $file = __DIR__ . '/Routes/' . $package . '.php';

    if (is_file($file)) {
        require $file;
    }
}
