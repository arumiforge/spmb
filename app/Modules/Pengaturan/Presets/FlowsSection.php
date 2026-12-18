<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Presets;

use App\Central\Models\School;
use App\Modules\Pengaturan\Forms\StandardFlow;
use App\Modules\Pengaturan\Models\Flow;
use App\Platform\Audit\Contracts\AuditActor;
use App\Platform\Presets\Contracts\PresetSection;
use Override;

/**
 * Preset section `flows` (D-225, D-228): `"standard"`, or a list of flows `[{"key": "applicant", "stages": [...]}]`
 * (stage shape in StandardFlow). A school without a stored flow follows the standard one, so `"standard"` stores
 * nothing on a fresh school; a stored flow that differs is replaced only with overwrite.
 */
final readonly class FlowsSection implements PresetSection
{
    public const string KEY = 'flows';

    #[Override]
    public function key(): string
    {
        return self::KEY;
    }

    #[Override]
    public function validate(mixed $data): array
    {
        if ($data === StandardFlow::PRESET_VALUE) {
            return [];
        }

        if (! is_array($data) || ! array_is_list($data) || $data === []) {
            return [self::KEY.': must be "standard" or a list of flows with key and stages.'];
        }

        $problems = [];
        $keys = [];

        foreach ($data as $i => $flow) {
            $key = is_array($flow) && is_string($flow['key'] ?? null) ? $flow['key'] : null;

            if ($key === null || ! in_array($key, StandardFlow::KEYS, true)) {
                $problems[] = self::KEY.".{$i}.key: must be one of ".implode(', ', StandardFlow::KEYS).'.';

                continue;
            }

            if (isset($keys[$key])) {
                $problems[] = self::KEY.".{$i}.key: appears more than once.";
            }

            $keys[$key] = true;

            foreach (StandardFlow::problems(['stages' => $flow['stages'] ?? null], 'en') as $path => $problem) {
                $problems[] = self::KEY.".{$i}.{$path}: {$problem}";
            }
        }

        return $problems;
    }

    #[Override]
    public function apply(mixed $data, School $school, bool $overwrite, bool $dryRun, ?AuditActor $actor = null): array
    {
        $standard = $data === StandardFlow::PRESET_VALUE;
        $flows = $standard
            ? [['key' => StandardFlow::APPLICANT, 'stages' => StandardFlow::definition()['stages']]]
            : (is_array($data) ? $data : []);
        $lines = [];

        foreach ($flows as $flow) {
            if (! is_array($flow) || ! is_string($flow['key'] ?? null)) {
                continue;
            }

            $definition = StandardFlow::normalise(['stages' => $flow['stages'] ?? []]);
            $stored = Flow::query()->where('key', $flow['key'])->first();

            if ($stored instanceof Flow) {
                if (! $overwrite || StandardFlow::normalise($stored->definition) === $definition) {
                    continue;
                }

                $lines[] = "replaced flow {$flow['key']}";
            } elseif ($standard) {
                continue;
            } else {
                $lines[] = "added flow {$flow['key']}";
            }

            if (! $dryRun) {
                $model = $stored ?? new Flow(['key' => $flow['key']]);
                $model->definition = $definition;
                $model->save();
            }
        }

        return $lines;
    }

    /**
     * `"standard"` when every stored flow equals the standard one (or none is stored), else every stored flow.
     */
    #[Override]
    public function export(School $school): mixed
    {
        $flows = [];
        $custom = false;

        foreach (Flow::query()->orderBy('key')->get() as $flow) {
            $definition = StandardFlow::normalise($flow->definition);
            $custom = $custom || $definition !== StandardFlow::definition();
            $flows[] = ['key' => $flow->key, 'stages' => $definition['stages']];
        }

        return $custom ? $flows : StandardFlow::PRESET_VALUE;
    }
}
