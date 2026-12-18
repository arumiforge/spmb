<?php

declare(strict_types=1);

namespace App\Pdf\Contracts;

use App\Pdf\Engine;

/**
 * Where the engine choice comes from: the settings `pdf.engine.<document>` (school), `pdf.fallback` (school) and
 * `plan.pdf_engines` (plan), docs/rewrite-plan.md §5. Until R2's settings store lands, ConfigEngineSettings reads
 * config/pdf.php; R2/R5 bind a settings-backed implementation.
 */
interface EngineSettings
{
    /** The chosen engine for a document type, or null when the school did not choose. */
    public function engineFor(string $documentType): ?Engine;

    /** @return list<Engine> the chain tried after the chosen engine fails, in order */
    public function fallback(): array;

    /** @return list<Engine> engines the school's plan allows */
    public function allowedEngines(): array;
}
