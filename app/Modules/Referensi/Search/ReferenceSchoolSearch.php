<?php

declare(strict_types=1);

namespace App\Modules\Referensi\Search;

use App\Modules\Referensi\Models\ReferenceSchool;
use Illuminate\Database\Eloquent\Builder;

/**
 * Search of the national school list alone (reference database, read-only) for the Platform Admin page: no school is
 * current on a central host, so OriginSchoolSearch (which also reads the school's own list) does not apply. Same
 * matching (trigram on `search_name`, or NPSN when the text is eight digits, D-212); inactive rows are included and
 * marked. Ranking: exact name or NPSN, then closeness. Reads only; stateless (Octane).
 *
 * @phpstan-type ReferenceSchoolResult array{id: int, npsn: string|null, name: string, level: string, status: string|null, active: bool, village: string|null, district: string|null, regency: string|null, province: string|null}
 */
final readonly class ReferenceSchoolSearch
{
    public const int LIMIT = 20;

    /** Shortest searchable text (after SearchName). */
    public const int MIN_LENGTH = 3;

    /**
     * @return list<ReferenceSchoolResult>
     */
    public function search(?string $query): array
    {
        $text = Trigram::text($query);

        if (strlen($text) < self::MIN_LENGTH) {
            return [];
        }

        $npsn = preg_match('/^\d{8}$/', $text) === 1 ? $text : null;

        $schools = Trigram::within('reference', static function () use ($text, $npsn): array {
            [$match, $bindings] = Trigram::match($text);

            return array_values(ReferenceSchool::query()
                ->select([
                    'id', 'npsn', 'name', 'search_name', 'level', 'status', 'is_active',
                    'village_name', 'district_name', 'regency_name', 'province_name',
                ])
                ->selectRaw('word_similarity(?, search_name) AS score', [$text])
                ->selectRaw('similarity(?, search_name) AS closeness', [$text])
                ->where(static function (Builder $where) use ($match, $bindings, $npsn): void {
                    $where->whereRaw($match, $bindings);

                    if ($npsn !== null) {
                        $where->orWhere('npsn', $npsn);
                    }
                })
                ->orderByRaw('CASE WHEN search_name = ? OR npsn = ? THEN 0 ELSE 1 END', [$text, $npsn ?? ''])
                ->orderByDesc('score')
                ->orderByDesc('closeness')
                ->orderBy('search_name')
                ->limit(self::LIMIT)
                ->get()
                ->all());
        });

        return array_map(static fn (ReferenceSchool $school): array => [
            'id' => $school->id,
            'npsn' => $school->npsn,
            'name' => $school->name,
            'level' => $school->level->label(),
            'status' => $school->status?->label(),
            'active' => $school->is_active,
            'village' => $school->village_name,
            'district' => $school->district_name,
            'regency' => $school->regency_name,
            'province' => $school->province_name,
        ], $schools);
    }
}
