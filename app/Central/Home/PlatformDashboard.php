<?php

declare(strict_types=1);

namespace App\Central\Home;

use App\Central\Models\Domain;
use App\Central\Models\School;
use App\Central\Schools\Provisioning\Models\ProvisioningRun;
use App\Enums\DomainStatus;
use App\Enums\SchoolStatus;
use Illuminate\Support\Facades\Route;

/**
 * The figures of the Platform Admin home page (`/` on a central host, D-167): schools per status, the latest
 * provisioning runs and the domains whose last check failed. Central tables only (`schools`, `provisioning_runs`,
 * `domains`): nothing is read from a school's own database, so no applicant or child data can appear here.
 */
final readonly class PlatformDashboard
{
    /** Number of provisioning runs shown. */
    public const int RUNS = 5;

    /** Number of failed domains shown (the total is counted separately). */
    public const int DOMAINS = 10;

    /** Order of the status tiles: what needs attention first after the active schools. */
    private const array STATUS_ORDER = [
        SchoolStatus::Active,
        SchoolStatus::Provisioning,
        SchoolStatus::Suspended,
        SchoolStatus::Archived,
    ];

    /**
     * Schools per status, every status present (0 when none).
     *
     * @return list<array{status: string, count: int}>
     */
    public function schoolCounts(): array
    {
        /** @var array<string, int|string> $totals */
        $totals = School::query()->toBase()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        return array_map(static fn (SchoolStatus $status): array => [
            'status' => $status->value,
            'count' => (int) ($totals[$status->value] ?? 0),
        ], self::STATUS_ORDER);
    }

    /**
     * The newest provisioning runs with their school, each linking to the school's page.
     *
     * @return list<array{id: int, status: string, school: string, url: string, at: string|null}>
     */
    public function latestRuns(): array
    {
        return array_values(ProvisioningRun::query()
            ->with('school:id,slug,name')
            ->latest('id')
            ->limit(self::RUNS)
            ->get()
            ->map(static fn (ProvisioningRun $run): array => [
                'id' => $run->id,
                'status' => $run->status->value,
                'school' => $run->school->name,
                'url' => url('/sekolah/'.$run->school->slug),
                'at' => ($run->finished_at ?? $run->started_at ?? $run->created_at)?->toIso8601String(),
            ])
            ->all());
    }

    /**
     * Domains whose last check failed, most recently checked first, each linking to the school's domain page.
     *
     * @return array{total: int, items: list<array{id: int, host: string, school: string, url: string, checkedAt: string|null}>}
     */
    public function failedDomains(): array
    {
        $query = Domain::query()->where('status', DomainStatus::Failed->value);

        $items = array_values((clone $query)
            ->with('school:id,slug,name')
            ->latest('checked_at')
            ->orderBy('host')
            ->limit(self::DOMAINS)
            ->get()
            ->map(static fn (Domain $domain): array => [
                'id' => $domain->id,
                'host' => $domain->host,
                'school' => $domain->school->name,
                'url' => url('/sekolah/'.$domain->school->slug.'/domain'),
                'checkedAt' => $domain->checked_at?->toIso8601String(),
            ])
            ->all());

        return ['total' => $query->count(), 'items' => $items];
    }

    /** The schools list (`/sekolah`), or null when the Sekolah pages are not installed. */
    public function schoolsUrl(): ?string
    {
        return Route::has('platform.sekolah.index') ? url('/sekolah') : null;
    }

    /**
     * Shortcuts to frequent platform pages; a page whose module is not installed is left out. Platform pages are
     * named on the first central host only, so the links are paths on the current host (like PlatformMenu).
     *
     * @return list<array{key: string, url: string}>
     */
    public function links(): array
    {
        $links = [];

        foreach (['newSchool' => ['/sekolah/baru', 'platform.sekolah.create'], 'server' => ['/kondisi-server', 'platform.server']] as $key => [$path, $route]) {
            if (Route::has($route)) {
                $links[] = ['key' => $key, 'url' => url($path)];
            }
        }

        return $links;
    }
}
