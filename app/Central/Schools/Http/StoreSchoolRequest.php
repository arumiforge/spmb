<?php

declare(strict_types=1);

namespace App\Central\Schools\Http;

use App\Central\Models\Domain;
use App\Central\Models\School;
use App\Central\Schools\Copy;
use App\Central\Schools\PresetOptions;
use App\Central\Schools\Provisioning\NewSchool;
use App\Platform\Plans\Models\Plan;
use App\Tenancy\DomainSchoolFinder;
use App\Tenancy\SchoolDatabaseManager;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The provisioning wizard (D-219): identity, domains, Super Admin and plan. Hosts are compared normalised (lower
 * case, no trailing dot); a host may not be a central host nor belong to another school. Messages match the
 * client checks of resources/js/pages/Platform/Sekolah/school-form.ts.
 */
final class StoreSchoolRequest extends FormRequest
{
    /** Slugs that are paths of these pages. */
    public const array RESERVED_SLUGS = ['baru'];

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'slug' => [
                'required', 'string', 'max:'.SchoolDatabaseManager::SLUG_MAX_LENGTH,
                static function (string $attribute, mixed $value, Closure $fail): void {
                    if (! is_string($value) || ! SchoolDatabaseManager::isValidSlug($value)) {
                        $fail(Copy::get('validation.slugFormat'));
                    } elseif (in_array($value, self::RESERVED_SLUGS, true)) {
                        $fail(Copy::get('validation.slugReserved'));
                    } elseif (School::query()->where('slug', $value)->exists()) {
                        $fail(Copy::get('validation.slugTaken'));
                    } else {
                        $databases = resolve(SchoolDatabaseManager::class);

                        if ($databases->exists($databases->databaseNameFor($value))) {
                            $fail(Copy::get('validation.databaseTaken'));
                        }
                    }
                },
            ],
            'preset' => ['nullable', 'string', Rule::in(PresetOptions::names())],
            'domain' => ['required', 'string', $this->hostRule()],
            'extra_domains' => ['nullable', 'string', 'max:2000', $this->hostRule()],
            'admin_name' => ['required', 'string', 'max:100'],
            'admin_email' => ['required', 'string', 'email', 'max:254'],
            'plan_id' => ['nullable', 'string', Rule::in(Plan::query()->where('active', true)->pluck('id')->all())],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => Copy::get('validation.nameRequired'),
            'name.max' => Copy::get('validation.nameTooLong'),
            'slug.required' => Copy::get('validation.slugRequired'),
            'slug.max' => Copy::get('validation.slugFormat'),
            'preset.in' => Copy::get('validation.presetUnknown'),
            'domain.required' => Copy::get('validation.domainRequired'),
            'admin_name.required' => Copy::get('validation.adminNameRequired'),
            'admin_name.max' => Copy::get('validation.adminNameTooLong'),
            'admin_email.required' => Copy::get('validation.adminEmailRequired'),
            'admin_email.email' => Copy::get('validation.adminEmailFormat'),
            'admin_email.max' => Copy::get('validation.adminEmailFormat'),
            'plan_id.in' => Copy::get('validation.planUnknown'),
        ];
    }

    public function newSchool(): NewSchool
    {
        $preset = $this->string('preset')->trim()->toString();
        $plan = $this->string('plan_id')->trim()->toString();

        return new NewSchool(
            slug: $this->string('slug')->trim()->toString(),
            name: $this->string('name')->trim()->toString(),
            hosts: $this->hosts(),
            preset: $preset !== '' ? $preset : null,
            adminName: $this->string('admin_name')->trim()->toString(),
            adminEmail: $this->string('admin_email')->trim()->lower()->toString(),
            planId: $plan !== '' ? $plan : null,
        );
    }

    /**
     * Primary host first, then the extra ones (one per line), normalised.
     *
     * @return list<string>
     */
    private function hosts(): array
    {
        return [$this->string('domain')->toString(), ...$this->lines($this->string('extra_domains')->toString())];
    }

    /**
     * @return list<string>
     */
    private function lines(string $value): array
    {
        return array_values(array_filter(
            array_map(Domain::normalizeHost(...), preg_split('/[\s,]+/', $value) ?: []),
            static fn (string $host): bool => $host !== '',
        ));
    }

    private function hostRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_string($value)) {
                return;
            }

            $finder = resolve(DomainSchoolFinder::class);
            $primary = Domain::normalizeHost($this->string('domain')->toString());
            $hosts = $attribute === 'domain' ? [Domain::normalizeHost($value)] : $this->lines($value);
            $seen = $attribute === 'domain' ? [] : [$primary];

            foreach ($hosts as $host) {
                $message = match (true) {
                    ! NewSchool::isValidHost($host) => 'validation.domainFormat',
                    $finder->isCentralHost($host) => 'validation.domainCentral',
                    in_array($host, $seen, true) => 'validation.domainTwice',
                    Domain::query()->where('host', $host)->exists() => 'validation.domainTaken',
                    default => null,
                };

                if ($message !== null) {
                    $fail(Copy::get($message, ['host' => $host]));

                    return;
                }

                $seen[] = $host;
            }
        };
    }
}
