<?php

namespace App\Libraries;

use CodeIgniter\Autoloader\FileLocator;

/**
 * File locator that names a file under app/Modules by its module namespace (Modules\<Name>\…).
 *
 * The framework tries the namespaces in order, and the App namespace (app/) comes first, so it would ask
 * the autoloader for App\Modules\<Name>\…. Composer then includes the file again, which declares the real
 * Modules\<Name>\… class a second time when it is already loaded (command discovery in a long test run).
 */
class ModuleFileLocator extends FileLocator
{
    public function findQualifiedNameFromPath(string $path)
    {
        $real    = realpath($path);
        $modules = realpath(APPPATH . 'Modules');

        if ($real === false || $modules === false || ! str_starts_with($real, $modules . DIRECTORY_SEPARATOR) || ! str_ends_with($real, '.php')) {
            return parent::findQualifiedNameFromPath($path);
        }

        /** @var class-string $class */
        $class = 'Modules\\' . str_replace(DIRECTORY_SEPARATOR, '\\', substr($real, strlen($modules) + 1, -4));

        return class_exists($class) ? $class : false;
    }
}
