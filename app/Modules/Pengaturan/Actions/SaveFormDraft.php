<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Actions;

use App\Modules\Pengaturan\Enums\FormStatus;
use App\Modules\Pengaturan\Forms\FormDefinitionValidator;
use App\Modules\Pengaturan\Models\FormDefinition;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Saves the draft of the applicant form (D-228). A school has at most one draft: the first save creates it as the
 * next version (a copy of the published form when no definition is given), later saves replace its definition.
 * The published form stays in use until PublishForm.
 */
final readonly class SaveFormDraft
{
    public function __construct(private EnsureStandardForm $ensure) {}

    /**
     * @param  array<mixed>|null  $definition  the whole definition; null starts a draft from the published form
     *
     * @throws ValidationException with the problems under `definition.<path>`
     */
    public function handle(?array $definition = null): FormDefinition
    {
        if ($definition !== null) {
            PublishForm::check($definition);
        }

        return DB::connection('tenant')->transaction(function () use ($definition): FormDefinition {
            $published = $this->ensure->handle();
            $draft = FormDefinition::draft();

            if ($draft instanceof FormDefinition && $definition === null) {
                return $draft;
            }

            $values = FormDefinitionValidator::normalise($definition ?? $published->definition);

            if ($draft instanceof FormDefinition) {
                $draft->fill(['definition' => $values])->save();

                return $draft;
            }

            return FormDefinition::query()->create([
                'version' => PublishForm::nextVersion(),
                'status' => FormStatus::Draft,
                'definition' => $values,
            ]);
        });
    }
}
