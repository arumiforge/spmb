<?php

declare(strict_types=1);

namespace App\Modules\Berkas\Providers;

use App\Platform\Modules\ModuleServiceProvider;

/**
 * Core module Berkas (rewrite plan §2.5, §13 R11; D-118, D-244): the upload service and private storage of applicant
 * documents (drafts and versions on the per-school disk) and the public download of document example files. The
 * staff queue comes in R13. Public routes live in Routes/public.php.
 */
final class BerkasServiceProvider extends ModuleServiceProvider
{
    public const string KEY = 'berkas';

    public function key(): string
    {
        return self::KEY;
    }

    public function label(): string
    {
        return 'Berkas';
    }

    public function isCore(): bool
    {
        return true;
    }

    public function routes(): void
    {
        $path = __DIR__.'/../Routes/public.php';

        if (is_file($path)) {
            require $path;
        }
    }
}
