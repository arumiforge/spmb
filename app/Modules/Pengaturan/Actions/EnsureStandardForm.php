<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Actions;

use App\Modules\Pengaturan\Forms\StandardForm;
use App\Modules\Pengaturan\Models\FormDefinition;

/**
 * Makes sure the current school has a published applicant form (D-228): a school without one gets the standard form
 * as a new published version. Used by the form page, the draft action and the `form` preset section. Call it inside
 * the school's tenancy.
 */
final readonly class EnsureStandardForm
{
    public function __construct(private PublishForm $publish) {}

    public function handle(): FormDefinition
    {
        return FormDefinition::published() ?? $this->publish->definition(StandardForm::definition());
    }
}
