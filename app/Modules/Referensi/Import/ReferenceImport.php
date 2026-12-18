<?php

declare(strict_types=1);

namespace App\Modules\Referensi\Import;

use App\Platform\Audit\AuditEvent;
use App\Platform\Audit\AuditLogger;
use App\Platform\Audit\Contracts\AuditActor;
use Closure;
use Illuminate\Database\Connection;
use Illuminate\Database\DatabaseManager;

/**
 * One run of `php artisan referensi:import` (rewrite plan §6.3, D-058, D-111, D-211): regions first, then schools,
 * each skipped while its manifest version is already loaded (unless forced), each checked against its manifest before
 * anything is written and written in one transaction on the `reference_owner` connection. The run leaves one central
 * audit event with the datasets, versions and counts.
 */
final readonly class ReferenceImport
{
    public const string CONNECTION = 'reference_owner';

    public const string AUDITABLE_TYPE = 'reference_import';

    public function __construct(
        private DatabaseManager $databases,
        private AuditLogger $audit,
    ) {}

    /**
     * @param  list<string>  $datasets  BundledLists::WILAYAH and/or BundledLists::SCHOOLS, in that order
     * @param  (Closure(string): void)|null  $progress  receives one line per step (operator output)
     * @return array<string, array{version: string, skipped: bool, previous: string|null, counts: array<string, int>}>
     */
    public function run(BundledLists $lists, array $datasets, bool $force = false, ?Closure $progress = null): array
    {
        $progress ??= static function (string $line): void {};
        $db = $this->connection();
        $results = [];

        try {
            $this->each($db, $lists, $datasets, $force, $progress, $results);
        } finally {
            // A list loaded before a later one failed is still logged.
            $this->log($results);
        }

        return $results;
    }

    /**
     * @param  list<string>  $datasets
     * @param  Closure(string): void  $progress
     * @param  array<string, array{version: string, skipped: bool, previous: string|null, counts: array<string, int>}>  $results
     */
    private function each(Connection $db, BundledLists $lists, array $datasets, bool $force, Closure $progress, array &$results): void
    {
        foreach ([BundledLists::WILAYAH, BundledLists::SCHOOLS] as $dataset) {
            if (! in_array($dataset, $datasets, true)) {
                continue;
            }

            $version = $dataset === BundledLists::WILAYAH ? $lists->regionManifest()['version'] : $lists->schoolManifest()['version'];
            $previous = $this->loadedVersion($db, $dataset);

            if (! $force && $previous === $version) {
                $progress(sprintf('%s: version %s is already loaded (use --force to load it again).', $dataset, $version));
                $results[$dataset] = ['version' => $version, 'skipped' => true, 'previous' => $previous, 'counts' => []];

                continue;
            }

            $progress(sprintf('%s: checking version %s against its manifest …', $dataset, $version));
            $counts = $dataset === BundledLists::WILAYAH
                ? $this->regions($db, $lists, $version)
                : $this->schools($db, $lists, $version, $progress);

            $results[$dataset] = ['version' => $version, 'skipped' => false, 'previous' => $previous, 'counts' => $counts];
        }
    }

    /**
     * @return array<string, int>
     */
    private function regions(Connection $db, BundledLists $lists, string $version): array
    {
        $regions = $lists->regions();

        return $db->transaction(function () use ($db, $regions, $version): array {
            $counts = new RegionImporter($db)->import($regions, $version);
            $this->recordVersion($db, BundledLists::WILAYAH, $version);

            return $counts;
        });
    }

    /**
     * @param  Closure(string): void  $progress
     * @return array<string, int>
     */
    private function schools(Connection $db, BundledLists $lists, string $version, Closure $progress): array
    {
        $manifest = $lists->schoolManifest();
        $lists->verifySchools();
        $matcher = RegionMatcher::fromConnection($db);

        if ($matcher->isEmpty()) {
            $progress('The region list is empty: schools are loaded without region codes (run --only=wilayah first).');
        }

        return $db->transaction(function () use ($db, $lists, $manifest, $matcher, $version, $progress): array {
            $importer = new SchoolImporter($db, $matcher, $version, now());

            foreach ($manifest['files'] as $entry) {
                $importer->import($lists->schools($entry));
                $progress(sprintf('  %s: %d schools', $entry['province'], $entry['schools']));
            }

            $this->recordVersion($db, BundledLists::SCHOOLS, $version);

            return $importer->report();
        });
    }

    private function loadedVersion(Connection $db, string $dataset): ?string
    {
        $version = $db->table('reference_versions')->where('dataset', $dataset)->value('version');

        return is_string($version) ? $version : null;
    }

    private function recordVersion(Connection $db, string $dataset, string $version): void
    {
        $now = now();

        $db->table('reference_versions')->upsert(
            [['dataset' => $dataset, 'version' => $version, 'imported_at' => $now, 'created_at' => $now, 'updated_at' => $now]],
            ['dataset'],
            ['version', 'imported_at', 'updated_at'],
        );
    }

    /**
     * One central audit event for the run, only when something was loaded.
     *
     * @param  array<string, array{version: string, skipped: bool, previous: string|null, counts: array<string, int>}>  $results
     */
    private function log(array $results): void
    {
        $loaded = array_filter($results, static fn (array $result): bool => ! $result['skipped']);

        if ($loaded === []) {
            return;
        }

        $this->audit->central(
            AuditEvent::Imported,
            self::AUDITABLE_TYPE,
            implode(',', array_keys($loaded)),
            array_map(static fn (array $result): array => ['version' => $result['previous']], $loaded),
            array_map(static fn (array $result): array => ['version' => $result['version']] + $result['counts'], $loaded),
            actor: AuditActor::console('referensi:import'),
        );
    }

    private function connection(): Connection
    {
        return $this->databases->connection(self::CONNECTION);
    }
}
