<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Actions;

use App\Modules\Pengaturan\Models\FormDefinition;

/**
 * Throws the draft of the applicant form away (D-228); the published form stays as it is. The delete is audited.
 */
final class DiscardFormDraft
{
    /**
     * @return bool whether there was a draft
     */
    public function handle(): bool
    {
        $draft = FormDefinition::draft();

        if (! $draft instanceof FormDefinition) {
            return false;
        }

        $draft->delete();

        return true;
    }
}
