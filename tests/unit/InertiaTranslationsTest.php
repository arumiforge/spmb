<?php

declare(strict_types=1);

use App\Libraries\Inertia\Translations;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * The `t` shared prop: whole CI4 language files, Indonesian as the base (plan 1.4).
 *
 * @internal
 */
final class InertiaTranslationsTest extends CIUnitTestCase
{
    public function testLoadsIndonesian(): void
    {
        $t = (new Translations())->load(['App'], 'id');

        $this->assertSame((require APPPATH . 'Language/id/App.php')['dashboard'], $t['App']['dashboard']);
    }

    public function testOtherLanguagesOverrideIndonesianKeyByKey(): void
    {
        $id = require APPPATH . 'Language/id/App.php';
        $en = require APPPATH . 'Language/en/App.php';
        $t  = (new Translations())->load(['App'], 'en');

        $this->assertSame($en['dashboard'] ?? $id['dashboard'], $t['App']['dashboard']);
        // Keys only Indonesian has still come through.
        $this->assertSame(count(array_replace_recursive($id, $en)), count($t['App']));
    }

    public function testModuleLanguageFilesAreFound(): void
    {
        $files = glob(APPPATH . 'Modules/*/Language/id/*.php') ?: [];
        $this->assertNotSame([], $files, 'no module language file to test with');
        $name = basename($files[0], '.php');

        $this->assertNotSame([], (new Translations())->load([$name], 'id')[$name]);
    }

    public function testUnknownOrUnsafeNamespaces(): void
    {
        $t = (new Translations())->load(['TidakAda', '../Config', 'App'], 'id');

        $this->assertSame([], $t['TidakAda']);
        $this->assertArrayNotHasKey('../Config', $t);
        $this->assertArrayHasKey('App', $t);
    }
}
