<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Forms;

use App\Modules\Pengaturan\Models\Flow;

/**
 * The applicant flow as data (D-228): the stages an applicant passes, in order, each with an `enabled` switch and its
 * options. Stored per flow key in `flows.definition`:
 *
 *     { "stages": [ { "key": "registration", "enabled": true, "options": {} }, … ] }
 *
 * Every stage appears once, in the fixed order below; registration and the announcement cannot be switched off. A
 * school without a stored flow follows the standard one (preset value `"flows": "standard"`).
 */
final class StandardFlow
{
    public const string PRESET_VALUE = 'standard';

    /** The flow every applicant follows; later flows (for example a transfer flow) get their own keys. */
    public const string APPLICANT = 'applicant';

    /** @var list<string> flow keys a school can store */
    public const array KEYS = [self::APPLICANT];

    /**
     * Stage key => [default enabled, can be switched off, options with their defaults (booleans only)].
     *
     * @var array<string, array{enabled: bool, optional: bool, options: array<string, bool>}>
     */
    public const array STAGES = [
        'registration' => ['enabled' => true, 'optional' => false, 'options' => []],
        'documents' => ['enabled' => true, 'optional' => true, 'options' => ['check_by_staff' => true]],
        'test' => ['enabled' => true, 'optional' => true, 'options' => ['has_scores' => true]],
        'interview' => ['enabled' => false, 'optional' => true, 'options' => ['with_parents' => true]],
        'announcement' => ['enabled' => true, 'optional' => false, 'options' => ['show_scores' => false]],
        'reregistration' => ['enabled' => true, 'optional' => true, 'options' => ['with_payment' => false]],
    ];

    /**
     * @return array{stages: list<array{key: string, enabled: bool, options: array<string, bool>}>}
     */
    public static function definition(): array
    {
        $stages = [];

        foreach (self::STAGES as $key => $stage) {
            $stages[] = ['key' => $key, 'enabled' => $stage['enabled'], 'options' => $stage['options']];
        }

        return ['stages' => $stages];
    }

    /**
     * The stored flow of the current school, or the standard one.
     *
     * @return array{stages: list<array{key: string, enabled: bool, options: array<string, bool>}>}
     */
    public static function current(string $key = self::APPLICANT): array
    {
        $stored = Flow::query()->where('key', $key)->value('definition');
        $definition = is_string($stored) ? json_decode($stored, true) : $stored;

        return is_array($definition) && self::problems($definition) === [] ? self::normalise($definition) : self::definition();
    }

    /** A yes/no option of a stage that is on (`announcement.show_scores`); false when the stage or option is missing. */
    public static function option(string $stage, string $option, string $key = self::APPLICANT): bool
    {
        foreach (self::current($key)['stages'] as $entry) {
            if ($entry['key'] === $stage) {
                return $entry['enabled'] && ($entry['options'][$option] ?? false) === true;
            }
        }

        return false;
    }

    /**
     * Whether a stage is switched on in the current school's flow.
     */
    public static function enabled(string $stage, string $key = self::APPLICANT): bool
    {
        foreach (self::current($key)['stages'] as $entry) {
            if ($entry['key'] === $stage) {
                return $entry['enabled'];
            }
        }

        return false;
    }

    /**
     * Problems of a flow definition, keyed by path (`stages.2.options.has_scores`); empty when it is fine.
     *
     * @return array<string, string>
     */
    public static function problems(mixed $definition, string $locale = 'id'): array
    {
        $message = static fn (string $problem, string $stage = ''): string => (string) __('PengaturanFormulir.flow_problems.'.$problem, ['stage' => $stage], $locale);

        if (! is_array($definition) || ! is_array($definition['stages'] ?? null) || ! array_is_list($definition['stages'])) {
            return ['stages' => $message('structure')];
        }

        $problems = [];
        $order = array_keys(self::STAGES);
        $seen = [];

        foreach ($definition['stages'] as $i => $stage) {
            $path = "stages.{$i}";
            $key = is_array($stage) && is_string($stage['key'] ?? null) ? $stage['key'] : null;

            if ($key === null || ! isset(self::STAGES[$key])) {
                $problems[$path.'.key'] = $message('unknown_stage', is_string($key) ? $key : '?');

                continue;
            }

            $name = (string) __('PengaturanFormulir.stages.'.$key.'.title', [], $locale);

            if (isset($seen[$key])) {
                $problems[$path.'.key'] = $message('duplicate_stage', $name);

                continue;
            }

            $seen[$key] = true;
            $enabled = $stage['enabled'] ?? null;

            if (! is_bool($enabled)) {
                $problems[$path.'.enabled'] = $message('structure');
            } elseif (! $enabled && ! self::STAGES[$key]['optional']) {
                $problems[$path.'.enabled'] = $message('always_on', $name);
            }

            $options = $stage['options'] ?? [];

            if (! is_array($options) || ($options !== [] && array_is_list($options))) {
                $problems[$path.'.options'] = $message('structure');

                continue;
            }

            foreach ($options as $option => $value) {
                if (! array_key_exists((string) $option, self::STAGES[$key]['options'])) {
                    $problems["{$path}.options.{$option}"] = $message('unknown_option', $name);
                } elseif (! is_bool($value)) {
                    $problems["{$path}.options.{$option}"] = $message('structure');
                }
            }
        }

        if ($problems === []) {
            $given = array_keys($seen);

            if (array_diff($order, $given) !== []) {
                $problems['stages'] = $message('missing_stage', (string) __('PengaturanFormulir.stages.'.array_first(array_diff($order, $given)).'.title', [], $locale));
            } elseif ($given !== $order) {
                $problems['stages'] = $message('order');
            }
        }

        return $problems;
    }

    /**
     * Canonical form of a valid flow: stages in the fixed order, every option present with missing ones at default.
     *
     * @param  array<mixed>  $definition
     * @return array{stages: list<array{key: string, enabled: bool, options: array<string, bool>}>}
     */
    public static function normalise(array $definition): array
    {
        $given = [];

        foreach (is_array($definition['stages'] ?? null) ? $definition['stages'] : [] as $stage) {
            if (is_array($stage) && is_string($stage['key'] ?? null)) {
                $given[$stage['key']] = $stage;
            }
        }

        $stages = [];

        foreach (self::STAGES as $key => $default) {
            $stage = $given[$key] ?? [];
            $enabled = $default['optional'] ? (bool) ($stage['enabled'] ?? $default['enabled']) : true;
            $options = [];

            foreach ($default['options'] as $option => $value) {
                $options[$option] = (bool) (is_array($stage['options'] ?? null) ? ($stage['options'][$option] ?? $value) : $value);
            }

            $stages[] = ['key' => $key, 'enabled' => $enabled, 'options' => $options];
        }

        return ['stages' => $stages];
    }
}
