<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Actions;

use App\Models\User;
use App\Modules\Pengaturan\Enums\FormStatus;
use App\Modules\Pengaturan\Forms\FormDefinitionValidator;
use App\Modules\Pengaturan\Models\FormDefinition;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Puts the draft of the applicant form to use (D-228): the draft becomes the published version and the version used
 * until now becomes an old version (`archived`). Applicants who registered earlier keep the version they filled in.
 * Both rows are audited through the model.
 */
final class PublishForm
{
    /**
     * Publishes the current draft.
     *
     * @throws ValidationException when there is no draft or the draft is not valid (any more)
     */
    public function handle(?User $by = null): FormDefinition
    {
        $draft = FormDefinition::draft();

        if (! $draft instanceof FormDefinition) {
            throw ValidationException::withMessages(['definition' => (string) __('PengaturanFormulir.problems.no_draft')]);
        }

        self::check($draft->definition);

        return DB::connection('tenant')->transaction(function () use ($draft, $by): FormDefinition {
            $this->archivePublished();
            $draft->fill(['status' => FormStatus::Published, 'published_at' => now(), 'published_by' => $by?->id])->save();

            return $draft;
        });
    }

    /**
     * Publishes a whole definition as a new version without a draft (standard form, presets). The definition must be
     * valid; it is stored normalised.
     *
     * @param  array<mixed>  $definition
     *
     * @throws ValidationException
     */
    public function definition(array $definition, ?User $by = null): FormDefinition
    {
        self::check($definition);

        return DB::connection('tenant')->transaction(function () use ($definition, $by): FormDefinition {
            $this->archivePublished();

            return FormDefinition::query()->create([
                'version' => self::nextVersion(),
                'status' => FormStatus::Published,
                'definition' => FormDefinitionValidator::normalise($definition),
                'published_at' => now(),
                'published_by' => $by?->id,
            ]);
        });
    }

    /**
     * The number of the next version: one above the highest stored version (a discarded draft's number is free again,
     * as no applicant ever used it).
     */
    public static function nextVersion(): int
    {
        $max = FormDefinition::query()->max('version');

        return (is_numeric($max) ? (int) $max : 0) + 1;
    }

    /**
     * @param  array<mixed>  $definition
     *
     * @throws ValidationException with the problems under `definition.<path>`
     */
    public static function check(array $definition): void
    {
        $problems = resolve(FormDefinitionValidator::class)->problems($definition, app()->getLocale());

        if ($problems !== []) {
            throw ValidationException::withMessages(array_combine(
                array_map(static fn (string $path): string => 'definition.'.$path, array_keys($problems)),
                array_values($problems),
            ));
        }
    }

    private function archivePublished(): void
    {
        // Model saves (not a mass update) so the change of status is audited.
        $published = FormDefinition::published();
        $published?->fill(['status' => FormStatus::Archived])->save();
    }
}
