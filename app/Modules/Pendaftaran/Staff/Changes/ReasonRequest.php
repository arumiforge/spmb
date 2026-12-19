<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Staff\Changes;

use Illuminate\Foundation\Http\FormRequest;
use Override;

/**
 * Every staff change to a registration needs a reason (D-251); it is kept in the registration history. Access is
 * checked by the route middleware (`can:pendaftar.edit` or `can:pendaftar.delete`), so the default `authorize` stays.
 */
class ReasonRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['reason' => ['required', 'string', 'min:5', 'max:500']];
    }

    /**
     * @return array<string, string>
     */
    #[Override]
    public function messages(): array
    {
        return [
            'reason.required' => __('PendaftaranStafDetail.errors.reasonRequired'),
            'reason.min' => __('PendaftaranStafDetail.errors.reasonShort'),
            'reason.max' => __('PendaftaranStafDetail.errors.reasonLong'),
        ];
    }

    public function reason(): string
    {
        return trim($this->string('reason')->toString());
    }
}
