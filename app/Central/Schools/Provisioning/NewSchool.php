<?php

declare(strict_types=1);

namespace App\Central\Schools\Provisioning;

use App\Central\Models\Domain;

/**
 * What a new school is provisioned with (wizard or `spmb:school:create`), checked by the caller. Hosts are
 * normalised; the first one is primary.
 */
final readonly class NewSchool
{
    /** Host name: labels of letters, digits and inner dashes, at most 253 characters. */
    public const string HOST_PATTERN = '/^(?=.{1,253}$)([a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?)(\.[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?)*$/';

    /** @var list<string> */
    public array $hosts;

    /**
     * @param  list<string>  $hosts
     */
    public function __construct(
        public string $slug,
        public string $name,
        array $hosts = [],
        public ?string $preset = null,
        public ?string $adminName = null,
        public ?string $adminEmail = null,
        public ?string $planId = null,
    ) {
        $this->hosts = array_values(array_unique(array_filter(
            array_map(Domain::normalizeHost(...), $hosts),
            static fn (string $host): bool => $host !== '',
        )));
    }

    public static function isValidHost(string $host): bool
    {
        return preg_match(self::HOST_PATTERN, $host) === 1;
    }

    /**
     * The run's `options` (everything but slug and name, which live on the school).
     *
     * @return array{preset: string|null, hosts: list<string>, admin_name: string|null, admin_email: string|null, plan_id: string|null}
     */
    public function options(): array
    {
        return [
            'preset' => $this->preset,
            'hosts' => $this->hosts,
            'admin_name' => $this->adminName,
            'admin_email' => $this->adminEmail !== null ? mb_strtolower($this->adminEmail) : null,
            'plan_id' => $this->planId,
        ];
    }
}
