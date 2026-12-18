<?php

declare(strict_types=1);

namespace Tests\Support\Presets;

use App\Central\Models\School;
use App\Platform\Audit\Contracts\AuditActor;
use App\Platform\Presets\Contracts\PresetSection;

/**
 * A preset section for tests: records each call (in one shared log, so the order across sections shows), reports a
 * problem for every item that is neither a string nor a list and returns one change line per item.
 */
final class FakeSection implements PresetSection
{
    /** @var list<string> */
    public static array $calls = [];

    public function __construct(private readonly string $key) {}

    public function key(): string
    {
        return $this->key;
    }

    public function validate(mixed $data): array
    {
        $problems = [];

        foreach (is_array($data) ? $data : [$data] as $index => $item) {
            if (! is_string($item) && ! is_array($item)) {
                $problems[] = "{$this->key}.{$index}: must be a string.";
            }
        }

        return $problems;
    }

    public function apply(mixed $data, School $school, bool $overwrite, bool $dryRun, ?AuditActor $actor = null): array
    {
        $current = School::current()?->is($school) === true ? 'current' : 'not current';
        self::$calls[] = "{$this->key} ({$current}, ".($dryRun ? 'dry run' : 'write').', '.($actor?->type->value ?? 'no actor').')';

        return array_map(fn (mixed $item): string => "{$this->key}: added ".(is_string($item) ? $item : '?'), is_array($data) ? array_values($data) : [$data]);
    }

    public function export(School $school): mixed
    {
        return [$this->key, School::current()?->is($school) === true];
    }
}
