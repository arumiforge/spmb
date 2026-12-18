<?php

declare(strict_types=1);

namespace App\Pdf;

use App\Pdf\Contracts\EngineSettings;

/**
 * Works out the ordered list of engines to try for a document (D-170, D-194):
 * the chosen engine (school setting, else the first allowed server engine), then the fallback chain; every engine
 * must be allowed by the plan and by the context (no browser outside a single download); the browser engine is never
 * a fallback, because it cannot fail on the server; no engine twice.
 */
final readonly class EngineResolver
{
    public function __construct(private EngineSettings $settings) {}

    /**
     * @return list<Engine>
     */
    public function chain(string $documentType, PdfContext $context): array
    {
        $allowed = array_values(array_filter(
            $this->settings->allowedEngines(),
            $context->allows(...),
        ));

        $chosen = $this->settings->engineFor($documentType);
        $chain = [];

        if ($chosen instanceof Engine && in_array($chosen, $allowed, true)) {
            $chain[] = $chosen;
        }

        foreach ($this->settings->fallback() as $engine) {
            if ($engine->rendersOnServer() && in_array($engine, $allowed, true) && ! in_array($engine, $chain, true)) {
                $chain[] = $engine;
            }
        }

        // Nothing chosen or allowed in the chain yet: any allowed server engine, then the browser when allowed.
        if ($chain === []) {
            usort($allowed, static fn (Engine $a, Engine $b): int => (int) $b->rendersOnServer() <=> (int) $a->rendersOnServer());
            $chain = $allowed === [] ? [] : [$allowed[0]];
        }

        return $chain;
    }
}
