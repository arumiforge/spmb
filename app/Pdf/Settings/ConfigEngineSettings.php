<?php

declare(strict_types=1);

namespace App\Pdf\Settings;

use App\Pdf\Contracts\EngineSettings;
use App\Pdf\Engine;
use Illuminate\Contracts\Config\Repository;

/**
 * Engine settings from config/pdf.php (D-194): the platform defaults used outside a school (central host, console
 * without a school) and by App\Pdf\Settings\SchoolEngineSettings where no setting applies. Unknown engine names
 * are ignored.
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

    public function gotenbergUrl(): string
    {
        $url = $this->config->get('pdf.gotenberg.url');

        return is_string($url) ? trim($url) : '';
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
