<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Staff\Changes;

use Override;

/**
 * The staff edit form: the answers (checked by UpdateRegistration against the form version) and the reason.
 */
final class UpdateRegistrationRequest extends ReasonRequest
{
    /**
     * @return array<string, list<string>>
     */
    #[Override]
    public function rules(): array
    {
        return [...parent::rules(), 'answers' => ['required', 'array']];
    }

    /**
     * @return array<array-key, mixed>
     */
    public function answers(): array
    {
        $answers = $this->input('answers');

        return is_array($answers) ? $answers : [];
    }
}
