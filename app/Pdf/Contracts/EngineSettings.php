<?php

declare(strict_types=1);

namespace App\Pdf\Contracts;

use App\Pdf\Engine;

/**
 * Where the engine choice comes from: the settings `pdf.engine.<document>` (school), `pdf.fallback` (school),
 * `plan.pdf_engines` (plan) and `platform.pdf.gotenberg_url` (platform), docs/rewrite-plan.md §5, D-194. Bound to
 * App\Pdf\Settings\SchoolEngineSettings; App\Pdf\Settings\ConfigEngineSettings (config/pdf.php) answers outside a
 * school.
 */
interface EngineSettings
{
    /** The chosen engine for a document type, or null when the school did not choose. */
    public function engineFor(string $documentType): ?Engine;

    /** @return list<Engine> the chain tried after the chosen engine fails, in order */
    public function fallback(): array;

    /** @return list<Engine> engines the school's plan allows */
    public function allowedEngines(): array;

    /** Base URL of Gotenberg; an empty string means the engine is unavailable. */
    public function gotenbergUrl(): string;
}
