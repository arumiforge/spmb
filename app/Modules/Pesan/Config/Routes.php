<?php

use CodeIgniter\Router\RouteCollection;

/**
 * Routes of the Pesan module (overhaul stage 14). Each work package owns one file in Config/Routes/:
 * `pengaturan.php` (templates, provider connection, webhook; package a1) and `kirim.php` (send screens,
 * delivery log; package a2). Indonesian slugs; every admin route carries a permission filter.
 *
 * @var RouteCollection $routes
 */
foreach (['pengaturan', 'kirim'] as $package) {
    $file = __DIR__ . '/Routes/' . $package . '.php';

    if (is_file($file)) {
        require $file;
    }
}
