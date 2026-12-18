<?php

declare(strict_types=1);

namespace App\Pdf\Settings;

use App\Pdf\Contracts\EngineSettings;
use App\Pdf\Engine;
use Illuminate\Contracts\Config\Repository;

/**
 * Stub source of the engine settings until R2's settings store lands (D-194): reads config/pdf.php. Unknown engine
 * names are ignored.
 */
final readonly class ConfigEngineSettings implements EngineSettings
{
    public function __construct(private Repository $config) {}

    public function engineFor(string $documentType): ?Engine
    {
        $value = $this->config->get('pdf.engines.'.$documentType) ?? $this->config->get('pdf.default_engine');

        return is_string($value) ? Engine::tryFrom($value) : null;
    }

    public function fallback(): array
    {
        return $this->engines('pdf.fallback');
    }

    public function allowedEngines(): array
    {
        return $this->engines('pdf.allowed_engines');
    }

    /**
     * @return list<Engine>
     */
    private function engines(string $key): array
    {
        $values = $this->config->get($key, []);
        $engines = [];

        foreach (is_array($values) ? $values : [] as $value) {
            $engine = is_string($value) ? Engine::tryFrom($value) : null;

            if ($engine instanceof Engine && ! in_array($engine, $engines, true)) {
                $engines[] = $engine;
            }
        }

        return $engines;
    }
}
