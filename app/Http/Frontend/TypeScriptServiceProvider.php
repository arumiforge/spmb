<?php

declare(strict_types=1);

namespace App\Http\Frontend;

use Override;
use Spatie\LaravelTypeScriptTransformer\LaravelData\LaravelDataTypeScriptTransformerExtension;
use Spatie\LaravelTypeScriptTransformer\TypeScriptTransformerApplicationServiceProvider;
use Spatie\TypeScriptTransformer\Transformers\EnumTransformer;
use Spatie\TypeScriptTransformer\TypeScriptTransformerConfigFactory;
use Spatie\TypeScriptTransformer\Writers\GlobalNamespaceWriter;

/**
 * Writes the TypeScript types of the laravel-data classes marked `#[TypeScript]` in app/Http/Data (the shared
 * props and their parts) and in each module's Data folder, and of every backed enum in a module's Enums folder (as
 * a union of its values), to resources/js/types/generated.d.ts: `php artisan typescript:transform`. The file is committed; run the command
 * after changing a class there. Registered in bootstrap/app.php.
 */
final class TypeScriptServiceProvider extends TypeScriptTransformerApplicationServiceProvider
{
    #[Override]
    protected function configure(TypeScriptTransformerConfigFactory $config): void
    {
        $config
            ->extension(new LaravelDataTypeScriptTransformerExtension)
            ->transformer(EnumTransformer::class)
            ->transformDirectories(app_path('Http/Data'), ...$this->moduleDirectories())
            ->outputDirectory(resource_path('js/types'))
            ->writer(new GlobalNamespaceWriter('generated.d.ts'))
            ->formatter(PrettierFormatter::class)
            ->withoutManifest();
    }

    /**
     * @return list<string>
     */
    private function moduleDirectories(): array
    {
        $directories = [...glob(app_path('Modules/*/Data')) ?: [], ...glob(app_path('Modules/*/Enums')) ?: []];

        return array_values(array_filter($directories, is_dir(...)));
    }
}
