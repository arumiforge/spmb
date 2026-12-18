<?php

declare(strict_types=1);

namespace App\Central\Domains\Http;

use App\Central\Domains\Copy;
use App\Central\Models\Domain;
use App\Tenancy\DomainSchoolFinder;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A new domain for a school (D-166, D-220): a valid host name, not used by any school and not a central host.
 * A pasted address (`https://host/path`) is reduced to its host first.
 */
final class AddDomainRequest extends FormRequest
{
    public const string HOST_PATTERN = '/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z](?:[a-z0-9-]{0,61}[a-z0-9])?$/';

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'host' => [
                'required',
                'string',
                'max:253',
                'regex:'.self::HOST_PATTERN,
                static function (string $attribute, mixed $value, Closure $fail): void {
                    if (is_string($value) && resolve(DomainSchoolFinder::class)->isCentralHost($value)) {
                        $fail(Copy::get('validation.hostCentral'));
                    }
                },
                Rule::unique(Domain::class, 'host'),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'host.required' => Copy::get('validation.hostRequired'),
            'host.max' => Copy::get('validation.hostFormat'),
            'host.regex' => Copy::get('validation.hostFormat'),
            'host.unique' => Copy::get('validation.hostTaken'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['host' => Copy::get('fields.host')];
    }

    public function host(): string
    {
        return $this->string('host')->toString();
    }

    protected function prepareForValidation(): void
    {
        $host = $this->input('host');

        if (is_string($host)) {
            $host = preg_replace('#^[a-z][a-z0-9+.-]*://#i', '', trim($host)) ?? '';
            $host = Domain::normalizeHost((string) preg_replace('#[/?\#:].*$#', '', $host));
        }

        $this->merge(['host' => $host]);
    }
}
