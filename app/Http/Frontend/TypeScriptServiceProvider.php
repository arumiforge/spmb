<?php

declare(strict_types=1);

namespace App\Http\Frontend;

use Override;
use Spatie\LaravelTypeScriptTransformer\LaravelData\LaravelDataTypeScriptTransformerExtension;
use Spatie\LaravelTypeScriptTransformer\TypeScriptTransformerApplicationServiceProvider;
use Spatie\TypeScriptTransformer\TypeScriptTransformerConfigFactory;
use Spatie\TypeScriptTransformer\Writers\GlobalNamespaceWriter;

/**
 * Writes the TypeScript types of the laravel-data classes marked `#[TypeScript]` in app/Http/Data (the shared
 * props and their parts) to resources/js/types/generated.d.ts: `php artisan typescript:transform`. The file is
 * committed; run the command after changing a class there. Registered in bootstrap/app.php.
 */
final class TypeScriptServiceProvider extends TypeScriptTransformerApplicationServiceProvider
{
    #[Override]
    protected function configure(TypeScriptTransformerConfigFactory $config): void
    {
        $config
            ->extension(new LaravelDataTypeScriptTransformerExtension)
            ->transformDirectories(app_path('Http/Data'))
            ->outputDirectory(resource_path('js/types'))
            ->writer(new GlobalNamespaceWriter('generated.d.ts'))
            ->formatter(PrettierFormatter::class)
            ->withoutManifest();
    }
}
