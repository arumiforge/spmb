<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Presets;

use App\Central\Models\School;
use App\Modules\Pengaturan\Actions\PublishForm;
use App\Modules\Pengaturan\Forms\FormDefinitionValidator;
use App\Modules\Pengaturan\Forms\StandardForm;
use App\Modules\Pengaturan\Models\FormDefinition;
use App\Platform\Audit\Contracts\AuditActor;
use App\Platform\Presets\Contracts\PresetSection;
use Override;

/**
 * Preset section `form` (D-225, D-228): `"standard"` for the standard applicant form, or a whole form definition (shape
 * in FormDefinitionValidator). Applying publishes it as a new version when the school has no published form; a
 * different published form is replaced (as a new version, the old one archived) only with overwrite. A draft is never
 * touched.
 */
final readonly class FormSection implements PresetSection
{
    public const string KEY = 'form';

    #[Override]
    public function key(): string
    {
        return self::KEY;
    }

    #[Override]
    public function validate(mixed $data): array
    {
        if ($data === StandardForm::PRESET_VALUE) {
            return [];
        }

        if (! is_array($data)) {
            return [self::KEY.': must be "standard" or a form definition with steps.'];
        }

        $problems = [];

        foreach (resolve(FormDefinitionValidator::class)->problems($data, 'en') as $path => $problem) {
            $problems[] = self::KEY.'.'.$path.': '.$problem;
        }

        return $problems;
    }

    #[Override]
    public function apply(mixed $data, School $school, bool $overwrite, bool $dryRun, ?AuditActor $actor = null): array
    {
        $standard = $data === StandardForm::PRESET_VALUE;
        /** @var array<string, mixed> $definition */
        $definition = $standard ? StandardForm::definition() : (is_array($data) ? $data : []);
        $published = FormDefinition::published();

        if ($published instanceof FormDefinition) {
            if (! $overwrite || FormDefinitionValidator::normalise($published->definition) === FormDefinitionValidator::normalise($definition)) {
                return [];
            }
        }

        $version = PublishForm::nextVersion();
        $line = ($published instanceof FormDefinition ? "replaced form version {$published->version} with version {$version}" : "published form version {$version}")
            .($standard ? ' (standard)' : '');

        if (! $dryRun) {
            resolve(PublishForm::class)->definition($definition);
        }

        return [$line];
    }

    /**
     * `"standard"` when the published form is the standard one (or none is published yet), else its definition.
     */
    #[Override]
    public function export(School $school): mixed
    {
        $published = FormDefinition::published();

        if (! $published instanceof FormDefinition || StandardForm::matches($published->definition)) {
            return StandardForm::PRESET_VALUE;
        }

        return FormDefinitionValidator::normalise($published->definition);
    }
}
