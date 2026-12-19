<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Staff\Changes;

use Override;

/**
 * The class and wave dialog: both ids and the reason; ChangeClassOrWave checks they are active and in the same year.
 */
final class ChangeClassOrWaveRequest extends ReasonRequest
{
    /**
     * @return array<string, list<string>>
     */
    #[Override]
    public function rules(): array
    {
        return [...parent::rules(), 'class_type_id' => ['required', 'integer'], 'wave_id' => ['required', 'integer']];
    }

    /**
     * @return array<string, string>
     */
    #[Override]
    public function messages(): array
    {
        return [
            ...parent::messages(),
            'class_type_id.required' => __('PendaftaranStafDetail.errors.class'),
            'class_type_id.integer' => __('PendaftaranStafDetail.errors.class'),
            'wave_id.required' => __('PendaftaranStafDetail.errors.wave'),
            'wave_id.integer' => __('PendaftaranStafDetail.errors.wave'),
        ];
    }
}
