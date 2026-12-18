<?php

declare(strict_types=1);

namespace Tests\Isolation;

/**
 * Every route must appear here (rewrite plan §9.3). RouteCoverageTest fails for a route in neither list.
 *
 * - CENTRAL: platform routes served only on central hosts (or framework routes without school data).
 * - CASES: school routes, each with the isolation test that proves another school's data stays out.
 *
 * Keys are "<METHOD> <uri>" as Laravel lists them (uri without the leading slash, `/` for the root), plus " @central"
 * for a route bound to the central hosts (`Route::domain`), so it does not clash with a school page on the same path.
 */
final class RouteCoverage
{
    /** @var array<string, string> route => why it is central */
    public const array CENTRAL = [
        'GET / @central' => 'platform landing page (central hosts only, middleware `central`)',
        'GET up' => 'health check, no data',
        'GET akses-dukungan @central' => 'platform page "Akses dukungan" (guard platform): schools with an active grant, no children data (tests/Isolation/SupportAccessIsolationTest.php)',
        'POST akses-dukungan/{grant}/masuk @central' => 'support hand-over (guard platform): only an active grant (tests/Isolation/SupportAccessIsolationTest.php)',
    ];

    /** @var array<string, string> route => isolation test file */
    public const array CASES = [
        'GET _probe' => 'tests/Isolation/OctaneLoopTest.php',
        'GET /' => 'tests/Isolation/FrontendIsolationTest.php',
        'GET en' => 'tests/Isolation/FrontendIsolationTest.php',
        'GET ar' => 'tests/Isolation/FrontendIsolationTest.php',
        'GET demo/dasbor' => 'tests/Isolation/FrontendIsolationTest.php',
        'GET pengguna' => 'tests/Isolation/PenggunaIsolationTest.php',
        'GET pengguna/tambah' => 'tests/Isolation/PenggunaIsolationTest.php',
        'POST pengguna' => 'tests/Isolation/PenggunaIsolationTest.php',
        'GET pengguna/keamanan' => 'tests/Isolation/PenggunaIsolationTest.php',
        'PUT pengguna/keamanan' => 'tests/Isolation/PenggunaIsolationTest.php',
        'GET pengguna/{pengguna}/ubah' => 'tests/Isolation/PenggunaIsolationTest.php',
        'PUT pengguna/{pengguna}' => 'tests/Isolation/PenggunaIsolationTest.php',
        'POST pengguna/{pengguna}/nonaktifkan' => 'tests/Isolation/PenggunaIsolationTest.php',
        'POST pengguna/{pengguna}/aktifkan' => 'tests/Isolation/PenggunaIsolationTest.php',
        'POST pengguna/{pengguna}/kata-sandi' => 'tests/Isolation/PenggunaIsolationTest.php',
        'DELETE pengguna/{pengguna}/verifikasi-dua-langkah' => 'tests/Isolation/PenggunaIsolationTest.php',
        'GET pengguna/keamanan/akses-dukungan' => 'tests/Isolation/SupportAccessIsolationTest.php',
        'POST pengguna/keamanan/akses-dukungan' => 'tests/Isolation/SupportAccessIsolationTest.php',
        'DELETE pengguna/keamanan/akses-dukungan' => 'tests/Isolation/SupportAccessIsolationTest.php',
        'DELETE pengguna/keamanan/akses-dukungan/sesi/{session}' => 'tests/Isolation/SupportAccessIsolationTest.php',
        'GET dukungan/masuk/{token}' => 'tests/Isolation/SupportAccessIsolationTest.php',
    ];
}
