<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Staff\Backup;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

/**
 * `POST admin/pendaftar/tambah`: only the shape here; the answers are checked by the form's own rules and each file
 * by the upload rules of its document type (AddRegistration). Files come as `files[<document type id>]`, as form data.
 * Access is the route's `can:pendaftar.create`; files also need what a Berkas tab upload needs (the controller).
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
            'files' => ['nullable', 'array'],
            'files.*' => ['file'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $line = __('PendaftaranStafCadangan.errors.file');

        return ['files.*.file' => is_string($line) ? $line : 'PendaftaranStafCadangan.errors.file'];
    }

    /**
     * The attached files by document type id.
     *
     * @return array<int, UploadedFile>
     */
    public function documentFiles(): array
    {
        $files = $this->file('files');
        $out = [];

        if (! is_array($files)) {
            return [];
        }

        foreach ($files as $typeId => $file) {
            if ($file instanceof UploadedFile && is_numeric($typeId)) {
                $out[(int) $typeId] = $file;
            }
        }

        return $out;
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
