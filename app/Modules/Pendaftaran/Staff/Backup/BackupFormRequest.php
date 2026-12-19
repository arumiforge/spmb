<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Staff\Backup;

use Illuminate\Foundation\Http\FormRequest;

/**
 * `POST admin/pendaftar/tambah`: only the shape here; the answers are checked by the form's own rules
 * (AddRegistration). Access is the route's `can:pendaftar.create`.
 */
final class BackupFormRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'answers' => ['present', 'array'],
            'method' => ['nullable', 'string'],
            'statements' => ['nullable', 'array'],
            'statements.*' => ['string', 'max:100'],
            'confirm' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<array-key, mixed>
     */
    public function answers(): array
    {
        $answers = $this->input('answers');

        return is_array($answers) ? $answers : [];
    }

    /**
     * @return list<string>
     */
    public function statements(): array
    {
        $statements = $this->input('statements');

        return is_array($statements) ? array_values(array_filter($statements, is_string(...))) : [];
    }

    public function registrationMethod(): ?string
    {
        $method = $this->input('method');

        return is_string($method) ? $method : null;
    }

    public function userAgentLine(): ?string
    {
        $agent = $this->userAgent();

        return $agent === null ? null : mb_substr($agent, 0, 500);
    }
}
