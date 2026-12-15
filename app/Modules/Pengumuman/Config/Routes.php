<?php

use CodeIgniter\Router\RouteCollection;

/**
 * Routes of the Pengumuman module (overhaul stage 13). Each work package owns one file in Config/Routes/:
 * `pengumuman.php` (announcements: admin, approval, public /pengumuman) and `hasil.php` (admission results,
 * outcome settings). Indonesian slugs; every admin route carries a permission filter.
 *
 * @var RouteCollection $routes
 */
foreach (['pengumuman', 'hasil'] as $package) {
    $file = __DIR__ . '/Routes/' . $package . '.php';

    if (is_file($file)) {
        require $file;
    }
}
