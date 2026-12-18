<?php

declare(strict_types=1);

namespace App\Platform\Presets;

use App\Central\Models\School;
use App\Platform\Presets\Contracts\PresetSection;
use Illuminate\Container\Attributes\Singleton;
use InvalidArgumentException;

/**
 * Registry of preset section appliers (D-225). Modules register their sections in their provider's boot:
 *
 *     $this->app->make(PresetSections::class)->register(new ClassesSection);
 *
 * Sections come back in the format's application order (Preset::SECTIONS), whatever the order of registration.
 * A section key may be registered again (the later one wins), so booting twice is harmless. A section of a preset
 * that has no registered applier is pending: PresetApplier reports it and does not fail.
 *
 * Filled at boot and read afterwards: safe as a process singleton under Octane.
 */
#[Singleton]
final class PresetSections
{
    /** @var array<string, PresetSection> */
    private array $sections = [];

    /**
     * @throws InvalidArgumentException when the key is not a section of the preset format
     */
    public function register(PresetSection $section): void
    {
        $key = $section->key();

        if (! in_array($key, Preset::SECTIONS, true)) {
            throw new InvalidArgumentException("Preset section [{$key}] is not part of the preset format; known: ".implode(', ', Preset::SECTIONS).'.');
        }

        $this->sections[$key] = $section;
    }

    public function has(string $key): bool
    {
        return isset($this->sections[$key]);
    }

    public function get(string $key): ?PresetSection
    {
        return $this->sections[$key] ?? null;
    }

    /**
     * Registered sections in application order, keyed by section key.
     *
     * @return array<string, PresetSection>
     */
    public function all(): array
    {
        $ordered = [];

        foreach (Preset::SECTIONS as $key) {
            if (isset($this->sections[$key])) {
                $ordered[$key] = $this->sections[$key];
            }
        }

        return $ordered;
    }

    /**
     * @return list<string>
     */
    public function keys(): array
    {
        return array_keys($this->all());
    }

    /**
     * Sections of the preset with content but no registered applier, with their number of entries.
     *
     * @return array<string, int>
     */
    public function pending(Preset $preset): array
    {
        return array_filter(
            $preset->sectionCounts(),
            fn (int $count, string $key): bool => ! $this->has($key),
            ARRAY_FILTER_USE_BOTH,
        );
    }

    /**
     * The school's data of every registered section in preset shape (section key => export), in application order.
     *
     * @return array<string, mixed>
     */
    public function export(School $school): array
    {
        /** @var array<string, mixed> */
        return $school->execute(fn (): array => array_map(
            static fn (PresetSection $section): mixed => $section->export($school),
            $this->all(),
        ));
    }
}
