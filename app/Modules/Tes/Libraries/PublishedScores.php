<?php

declare(strict_types=1);

namespace Modules\Tes\Libraries;

use CodeIgniter\Database\BaseConnection;
use Modules\Tes\Models\TestComponentModel;
use Modules\Tes\Models\TestResultModel;
use Modules\Tes\Models\TestSummaryModel;

/**
 * What an applicant may see of their test scores (D-123, D-124): nothing until the score summary is published,
 * that is until every active component of the year has a published result. Then only the published values of
 * the active components in display order, the totals and the publish date; never the staff note on a result or
 * the committee note (`recommendation`). Read by the status page /cek-status/data; the card PDF and
 * /kartu/<token> never show scores.
 */
class PublishedScores
{
    /**
     * @return array{components: list<array{name: string, kind: string, value: string}>, total: string|null, weightedTotal: string|null, publishedAt: string}|null
     */
    public static function forRegistration(int $registrationId, ?BaseConnection $db = null): ?array
    {
        $db ??= db_connect();
        $summary = (new TestSummaryModel($db))->forRegistration($registrationId);

        if ($summary === null || $summary['status'] !== TestResultModel::PUBLISHED || $summary['published_at'] === null) {
            return null;
        }

        $yearId = (int) ($db->table('registrations')->select('academic_year_id')->where('id', $registrationId)
            ->get()->getRowArray()['academic_year_id'] ?? 0);
        $components = (new TestComponentModel($db))->forYear($yearId, true);
        $results    = (new TestResultModel($db))->forRegistration($registrationId);

        if ($components === []) {
            return null;
        }

        $out = [];

        foreach ($components as $component) {
            $result = $results[(int) $component['id']] ?? null;

            // A component switched on after the announcement: the summary is stale, show nothing.
            if ($result === null || $result['status'] !== TestResultModel::PUBLISHED || ! self::hasValue($result)) {
                return null;
            }

            $out[] = [
                'name'  => (string) $component['name'],
                'kind'  => (string) $component['kind'],
                'value' => self::value($component, $result),
            ];
        }

        helper('ui');

        return [
            'components'    => $out,
            'total'         => $summary['total'] === null ? null : self::number($summary['total']),
            'weightedTotal' => $summary['weighted_total'] === null ? null : self::number($summary['weighted_total']),
            'publishedAt'   => tanggal_indo(substr((string) $summary['published_at'], 0, 10)),
        ];
    }

    /**
     * Whether a result holds a value: a score, or a grade that is not blank.
     *
     * @param array<string, mixed> $result test_results row
     */
    public static function hasValue(array $result): bool
    {
        return $result['score'] !== null || trim((string) ($result['grade'] ?? '')) !== '';
    }

    /**
     * The shown value of a result: the score (Indonesian number format) for a score component, else the grade.
     *
     * @param array<string, mixed> $component test_components row
     * @param array<string, mixed> $result    test_results row
     */
    public static function value(array $component, array $result): string
    {
        if ($component['kind'] === TestComponentModel::SCORE && $result['score'] !== null) {
            return self::number($result['score']);
        }

        return $result['grade'] !== null && trim((string) $result['grade']) !== '' ? (string) $result['grade'] : self::number($result['score'] ?? '');
    }

    /**
     * "85,5" from 85.50, "90" from 90.00, "1.250,25" from 1250.25 (id-ID; no trailing zeros).
     */
    public static function number(float|int|string $value): string
    {
        if ($value === '') {
            return '';
        }

        $formatted = number_format((float) $value, 2, ',', '.');

        return rtrim(rtrim($formatted, '0'), ',');
    }
}
