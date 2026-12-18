<?php

declare(strict_types=1);

namespace App\Pdf\Settings;

use App\Central\Models\School;
use App\Pdf\Contracts\EngineSettings;
use App\Pdf\Engine;
use App\Platform\Plans\PlanLimitKey;
use App\Platform\Plans\PlanLimits;
use App\Platform\Settings\Contracts\PlatformSettings;
use App\Platform\Settings\Contracts\SchoolSettings;
use App\Platform\Settings\SettingsCatalogue;
use Illuminate\Contracts\Container\Container;

/**
 * Engine settings from the settings store (D-194, rewrite plan §5):
 * - `pdf.engine.<document>` and `pdf.fallback` of the current school;
 * - `plan.pdf_engines` of the school's plan (no limit = every engine);
 * - `platform.pdf.gotenberg_url` (env `PDF_GOTENBERG_URL` wins, then the value stored in the platform panel, then
 *   config/pdf.php).
 *
 * Outside a school (central host, console) and for document types without their own setting it answers with
 * ConfigEngineSettings (config/pdf.php). The scoped stores are resolved on every call, so an instance never answers
 * for another school or request (Octane).
 */
final readonly class SchoolEngineSettings implements EngineSettings
{
    public function __construct(private Container $container, private ConfigEngineSettings $defaults) {}

    public function engineFor(string $documentType): ?Engine
    {
        $key = 'pdf.engine.'.$documentType;

        if (! $this->hasSchool() || ! $this->catalogue()->has($key)) {
            return $this->defaults->engineFor($documentType);
        }

        $value = $this->school()->get($key);

        return is_string($value) ? Engine::tryFrom($value) : null;
    }

    public function fallback(): array
    {
        if (! $this->hasSchool()) {
            return $this->defaults->fallback();
        }

        return $this->engines($this->school()->get('pdf.fallback'));
    }

    public function allowedEngines(): array
    {
        if (! $this->hasSchool()) {
            return $this->defaults->allowedEngines();
        }

        $limit = $this->container->make(PlanLimits::class)->limit(PlanLimitKey::PdfEngines);

        return $limit === null ? Engine::cases() : $this->engines($limit);
    }

    public function gotenbergUrl(): string
    {
        $url = $this->container->make(PlatformSettings::class)->get('platform.pdf.gotenberg_url');

        return is_string($url) && trim($url) !== '' ? trim($url) : $this->defaults->gotenbergUrl();
    }

    /**
     * Known engines of a stored list, in order, without duplicates.
     *
     * @return list<Engine>
     */
    private function engines(mixed $values): array
    {
        $engines = [];

        foreach (is_array($values) ? $values : [] as $value) {
            $engine = is_string($value) ? Engine::tryFrom($value) : null;

            if ($engine instanceof Engine && ! in_array($engine, $engines, true)) {
                $engines[] = $engine;
            }
        }

        return $engines;
    }

    private function hasSchool(): bool
    {
        return School::current() instanceof School;
    }

    private function school(): SchoolSettings
    {
        return $this->container->make(SchoolSettings::class);
    }

    private function catalogue(): SettingsCatalogue
    {
        return $this->container->make(SettingsCatalogue::class);
    }
}
