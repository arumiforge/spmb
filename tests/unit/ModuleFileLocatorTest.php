<?php

declare(strict_types=1);

use App\Libraries\ModuleFileLocator;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Services;

/**
 * @internal
 */
final class ModuleFileLocatorTest extends CIUnitTestCase
{
    public function testNamesAModuleFileByItsModuleNamespaceEvenWhenTheClassIsLoaded(): void
    {
        $path = APPPATH . 'Modules/Referensi/Commands/ImportSchools.php';
        $this->assertTrue(class_exists('Modules\Referensi\Commands\ImportSchools'));

        // A fresh locator (as after a service reset) must not include the file again under App\Modules\….
        $locator = new ModuleFileLocator(Services::autoloader());

        $this->assertSame('Modules\Referensi\Commands\ImportSchools', $locator->findQualifiedNameFromPath($path));
        $this->assertFalse(class_exists('App\Modules\Referensi\Commands\ImportSchools', false));
    }

    public function testLeavesOtherFilesToTheFramework(): void
    {
        $locator = new ModuleFileLocator(Services::autoloader());

        $this->assertSame('App\Libraries\HtmlMinifier', $locator->findQualifiedNameFromPath(APPPATH . 'Libraries/HtmlMinifier.php'));
        $this->assertFalse($locator->findQualifiedNameFromPath(APPPATH . 'Modules/Referensi/Missing.php'));
        $this->assertInstanceOf(ModuleFileLocator::class, service('locator'));
    }
}
