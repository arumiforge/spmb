<?php

declare(strict_types=1);

namespace App\Tenancy;

use App\Central\Models\Domain;
use App\Central\Models\School;
use Illuminate\Http\Request;
use Spatie\Multitenancy\TenantFinder\TenantFinder;

/**
 * Resolves the school of a request from its host (central `domains`, D-165/D-166). Central hosts
 * (`multitenancy.central_domains`, env CENTRAL_DOMAINS) never resolve to a school.
 */
final class DomainSchoolFinder extends TenantFinder
{
    public function findForRequest(Request $request): ?School
    {
        return $this->findForHost($request->getHost());
    }

    public function findForHost(string $host): ?School
    {
        $host = Domain::normalizeHost($host);

        if ($host === '' || $this->isCentralHost($host)) {
            return null;
        }

        $domain = Domain::query()->with('school')->where('host', $host)->first();

        return $domain?->school;
    }

    public function isCentralHost(string $host): bool
    {
        return in_array(Domain::normalizeHost($host), $this->centralHosts(), true);
    }

    /**
     * @return list<string>
     */
    public function centralHosts(): array
    {
        /** @var list<string>|string|null $configured */
        $configured = config('multitenancy.central_domains', []);

        $hosts = is_string($configured) ? explode(',', $configured) : ($configured ?? []);

        return array_values(array_filter(
            array_map(static fn (string $host): string => Domain::normalizeHost($host), $hosts),
            static fn (string $host): bool => $host !== '',
        ));
    }
}
