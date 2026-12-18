<?php

declare(strict_types=1);

namespace App\Platform\Presets;

use App\Central\Models\School;
use App\Platform\Audit\Contracts\AuditActor;
use App\Platform\Audit\Contracts\AuditActorResolver;
use App\Platform\Audit\Listeners\RecordSettingChange;
use App\Platform\Audit\Models\AuditLog;
use App\Platform\Modules\ModuleManager;
use App\Platform\Modules\ModuleRegistry;
use App\Platform\Plans\PlanLimitKey;
use App\Platform\Plans\PlanLimits;
use App\Platform\Presets\Contracts\UsesPresetFiles;
use App\Platform\Presets\Exceptions\InvalidPreset;
use App\Platform\Settings\Contracts\SchoolSettings;
use App\Platform\Settings\SettingCaster;
use App\Platform\Settings\SettingsCatalogue;
use DateTimeInterface;
use Illuminate\Contracts\Container\Container;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Applies a preset to a school (D-186), inside the school's tenancy (`School::execute`), through the settings store
 * and the module manager so every change is audited, as the console actor `spmb:preset:apply` unless told otherwise.
 *
 * - Settings: by default only what is missing is added; a stored value (`SchoolSettings::has`) is kept. With
 *   `$overwrite` the file wins. Writing the same value again changes nothing, so re-applying is idempotent.
 * - Modules (only when the file has `modules`): synced to exactly that list (core modules stay on). In the default
 *   mode only while the school's modules were never chosen, that is while its audit log has no `school.modules`
 *   change; with `$overwrite` always.
 * - Assets (PresetAssets): image files copied to the school disk and named in their settings, same rule as settings.
 * - `messages.webhook_secret`: generated (40 random characters) when the school has none.
 * - Table-backed sections (D-225): each registered section applier (PresetSections) in application order, between
 *   assets and modules; a section with content but no applier is reported as not applied yet (pending), not an error.
 *   A section that names files of the preset folder (UsesPresetFiles) has them checked with its data and copied to
 *   the school disk right before it is applied.
 *
 * Order: settings, assets, sections (Preset::SECTIONS), modules.
 * One tenant transaction per school. Resolves the scoped settings store, module manager and plan limits per call.
 */
final readonly class PresetApplier
{
    public const string ACTOR = 'spmb:preset:apply';

    public const string WEBHOOK_SECRET = 'messages.webhook_secret';

    public const int WEBHOOK_SECRET_LENGTH = 40;

    public function __construct(
        private Container $container,
        private SettingsCatalogue $catalogue,
        private SettingCaster $caster,
        private PresetAssets $assets,
        private PresetSections $sections,
    ) {}

    /**
     * Checks the parts of the preset that depend on the school's plan (modules, website languages and PDF engines) and
     * the content of every section that has a registered applier.
     *
     * @throws InvalidPreset
     */
    public function check(Preset $preset, School $school): void
    {
        $plans = $this->container->make(PlanLimits::class);
        $registry = $this->container->make(ModuleRegistry::class);

        foreach ($preset->modules ?? [] as $module) {
            if (! $registry->isCore($module) && ! $plans->allowsModule($module, $school)) {
                throw InvalidPreset::key($preset->file, 'modules', "module [{$module}] is not in the plan of school [{$school->slug}].");
            }
        }

        foreach ($preset->settings as $key => $value) {
            $limit = match (true) {
                $key === 'school.languages' => PlanLimitKey::Languages,
                str_starts_with($key, 'pdf.engine.') => PlanLimitKey::PdfEngines,
                default => null,
            };

            if ($limit === null) {
                continue;
            }

            foreach ((array) $value as $code) {
                if (! $plans->allows($limit, $code, $school)) {
                    $shown = is_scalar($code) ? (string) $code : '?';

                    throw InvalidPreset::key($preset->file, 'settings.'.$key, "[{$shown}] is not in {$limit->value} of school [{$school->slug}].");
                }
            }
        }

        foreach ($this->sections->all() as $key => $section) {
            if (! $preset->hasSection($key)) {
                continue;
            }

            $problems = $section->validate($preset->section($key));

            if ($problems === [] && $section instanceof UsesPresetFiles) {
                $problems = $section->validateFiles($preset->section($key), $preset->directory);
            }

            if ($problems !== []) {
                throw InvalidPreset::key($preset->file, $key, implode(' ', $problems));
            }
        }
    }

    /**
     * @throws InvalidPreset when the school's plan does not allow part of the preset
     */
    public function apply(Preset $preset, School $school, bool $overwrite = false, bool $dryRun = false, ?AuditActor $actor = null): PresetResult
    {
        $this->check($preset, $school);

        $actor ??= AuditActor::console(self::ACTOR);

        /** @var PresetResult */
        return $school->execute(fn (): PresetResult => $this->container->make(AuditActorResolver::class)->actingAs(
            $actor,
            fn (): PresetResult => $dryRun
                ? $this->run($preset, $school, $overwrite, true, $actor)
                : DB::connection('tenant')->transaction(fn (): PresetResult => $this->run($preset, $school, $overwrite, false, $actor)),
        ));
    }

    private function run(Preset $preset, School $school, bool $overwrite, bool $dryRun, AuditActor $actor): PresetResult
    {
        $settings = $this->container->make(SchoolSettings::class);
        $added = $kept = $overwritten = [];

        foreach ($preset->settings as $key => $value) {
            if (! $settings->has($key)) {
                $added[] = $key;
            } elseif (! $overwrite || $this->same($key, $settings->value($key)->value, $value)) {
                $kept[] = $key;

                continue;
            } else {
                $overwritten[] = $key;
            }

            if (! $dryRun) {
                $settings->set($key, $value);
            }
        }

        $assets = $this->assets->apply($preset, $settings, $overwrite, $dryRun);
        $added = [...$added, ...$assets['added']];
        $kept = [...$kept, ...$assets['kept']];
        $overwritten = [...$overwritten, ...$assets['overwritten']];

        $generated = $settings->get(self::WEBHOOK_SECRET) === null;

        if ($generated) {
            $added[] = self::WEBHOOK_SECRET;

            if (! $dryRun) {
                $settings->set(self::WEBHOOK_SECRET, Str::random(self::WEBHOOK_SECRET_LENGTH));
            }
        }

        $sections = [];
        $copied = $assets['copied'];

        foreach ($this->sections->all() as $key => $section) {
            if ($preset->hasSection($key)) {
                if ($section instanceof UsesPresetFiles) {
                    $copied = [...$copied, ...$section->copyFiles($preset->section($key), $preset->directory, $overwrite, $dryRun)];
                }

                $sections[$key] = $section->apply($preset->section($key), $school, $overwrite, $dryRun, $actor);
            }
        }

        [$modules, $on, $off] = $this->modules($preset, $overwrite, $dryRun);

        return new PresetResult(
            school: $school->slug,
            dryRun: $dryRun,
            added: $added,
            kept: $kept,
            overwritten: $overwritten,
            modules: $modules,
            modulesOn: $on,
            modulesOff: $off,
            generatedWebhookSecret: $generated,
            notAppliedYet: $this->sections->pending($preset),
            copiedAssets: $copied,
            sections: $sections,
        );
    }

    /**
     * @return array{string, list<string>, list<string>}
     */
    private function modules(Preset $preset, bool $overwrite, bool $dryRun): array
    {
        if ($preset->modules === null) {
            return [PresetResult::MODULES_NOT_IN_PRESET, [], []];
        }

        if (! $overwrite && $this->modulesChosenBefore()) {
            return [PresetResult::MODULES_KEPT, [], []];
        }

        $manager = $this->container->make(ModuleManager::class);
        $before = $manager->enabled();
        $after = array_values(array_unique([...ModuleRegistry::CORE, ...$preset->modules]));
        sort($after);

        $on = array_values(array_diff($after, $before));
        $off = array_values(array_diff($before, $after));

        if ($on === [] && $off === []) {
            return [PresetResult::MODULES_UNCHANGED, [], []];
        }

        if (! $dryRun) {
            $manager->sync($preset->modules);
        }

        return [PresetResult::MODULES_SYNCED, $on, $off];
    }

    /**
     * Whether anyone (a preset, the Super Admin screen) ever changed the current school's modules.
     */
    private function modulesChosenBefore(): bool
    {
        return AuditLog::query()
            ->where('auditable_type', RecordSettingChange::AUDITABLE_TYPE)
            ->where('auditable_id', ModuleManager::SETTING)
            ->exists();
    }

    private function same(string $key, mixed $current, mixed $input): bool
    {
        $definition = $this->catalogue->get($key);
        $new = $this->caster->cast($definition, $this->caster->validate($definition, $input));

        return $this->canonical($current) === $this->canonical($new);
    }

    private function canonical(mixed $value): mixed
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format(DateTimeInterface::ATOM);
        }

        if (! is_array($value)) {
            return $value;
        }

        $value = array_map($this->canonical(...), $value);

        if (! array_is_list($value)) {
            ksort($value);
        }

        return $value;
    }
}
