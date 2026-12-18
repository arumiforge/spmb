<?php

declare(strict_types=1);

namespace App\Central\Domains;

use App\Central\Domains\Checks\CheckItem;
use App\Central\Domains\Models\DomainCheck;
use App\Central\Models\Domain;
use App\Central\Models\School;

/**
 * Props of the domain page of a school (D-220): each domain with its latest checklist and a short history.
 * Domains are technical data of the platform, no school or children's data.
 */
final class DomainPresenter
{
    public const int HISTORY = 10;

    /**
     * @return list<array<string, mixed>>
     */
    public static function domains(School $school): array
    {
        $domains = $school->domains()
            ->with(['checks' => static fn ($query) => $query->limit(self::HISTORY)])
            ->orderByDesc('is_primary')
            ->orderBy('host')
            ->get();

        return array_values($domains->map(static fn (Domain $domain): array => self::domain($domain))->all());
    }

    /**
     * @return array<string, mixed>
     */
    private static function domain(Domain $domain): array
    {
        /** @var list<DomainCheck> $checks */
        $checks = $domain->checks->take(self::HISTORY)->values()->all();
        $latest = $checks[0] ?? null;

        return [
            'id' => $domain->id,
            'host' => $domain->host,
            'isPrimary' => $domain->is_primary,
            'status' => $domain->status->value,
            'checkedAt' => $domain->checked_at?->toIso8601String(),
            'items' => self::items($latest),
            'history' => array_map(static fn (DomainCheck $check): array => [
                'id' => $check->id,
                'ok' => $check->ok,
                'checkedAt' => $check->checked_at->toIso8601String(),
                'failed' => array_values(array_map(
                    static fn (array $result): string => CheckItem::tryFrom($result['key'])?->label() ?? $result['key'],
                    array_filter($check->results, static fn (array $result): bool => $result['state'] === 'failed'),
                )),
            ], $checks),
        ];
    }

    /**
     * Every checklist item in order, with the latest state (null: not checked yet).
     *
     * @return list<array{key: string, label: string, state: string|null, hint: string|null}>
     */
    private static function items(?DomainCheck $check): array
    {
        $byKey = [];
        foreach ($check instanceof DomainCheck ? $check->results : [] as $result) {
            $byKey[$result['key']] = $result;
        }

        return array_map(static fn (CheckItem $item): array => [
            'key' => $item->value,
            'label' => $item->label(),
            'state' => $byKey[$item->value]['state'] ?? null,
            'hint' => $byKey[$item->value]['hint'] ?? null,
        ], CheckItem::cases());
    }
}
