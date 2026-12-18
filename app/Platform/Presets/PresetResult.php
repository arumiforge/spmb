<?php

declare(strict_types=1);

namespace App\Platform\Presets;

/**
 * What applying a preset to one school did (or, in a dry run, would do).
 */
final readonly class PresetResult
{
    public const string MODULES_NOT_IN_PRESET = 'not in preset';

    /** Default mode: the school's modules were chosen before (audit log), so the preset leaves them alone. */
    public const string MODULES_KEPT = 'kept';

    public const string MODULES_UNCHANGED = 'unchanged';

    public const string MODULES_SYNCED = 'synced';

    /**
     * @param  list<string>  $added  setting keys that had no stored value and now have the preset's
     * @param  list<string>  $kept  setting keys whose stored value stays (default mode, or the same value)
     * @param  list<string>  $overwritten  setting keys whose stored value the preset replaced (--overwrite)
     * @param  list<string>  $modulesOn  modules switched on by the sync
     * @param  list<string>  $modulesOff  modules switched off by the sync
     * @param  array<string, int>  $notAppliedYet  sections of the file that later stages apply
     */
    public function __construct(
        public string $school,
        public bool $dryRun,
        public array $added,
        public array $kept,
        public array $overwritten,
        public string $modules,
        public array $modulesOn = [],
        public array $modulesOff = [],
        public bool $generatedWebhookSecret = false,
        public array $notAppliedYet = [],
    ) {}

    public function changed(): bool
    {
        return $this->added !== [] || $this->overwritten !== [] || $this->modules === self::MODULES_SYNCED;
    }
}
