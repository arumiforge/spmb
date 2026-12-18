<?php

declare(strict_types=1);

namespace App\Pdf;

use App\Pdf\Contracts\EngineSettings;
use App\Pdf\Contracts\PdfRenderer;
use App\Pdf\Settings\SchoolEngineSettings;
use Illuminate\Support\ServiceProvider;
use Override;

/**
 * PDF service (D-170): templates under the `pdf::` view namespace (resources/pdf), the renderer and the engine
 * settings. Everything is bound as a plain (non-singleton) binding or a stateless singleton, safe under Octane.
 */
final class PdfServiceProvider extends ServiceProvider
{
    #[Override]
    public function register(): void
    {
        $this->app->bind(EngineSettings::class, SchoolEngineSettings::class);
        $this->app->bind(PdfRenderer::class, PdfManager::class);
    }

    public function boot(): void
    {
        $this->loadViewsFrom(PdfHtml::resourcePath(), 'pdf');
    }
}
