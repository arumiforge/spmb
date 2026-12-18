<?php

declare(strict_types=1);

namespace App\Modules\Referensi\Import;

use App\Modules\Referensi\Enums\RegionLevel;
use App\Modules\Referensi\Support\SearchName;
use Illuminate\Database\ConnectionInterface;

/**
 * Loads the region list into `regions` (D-111, D-211) through the owner connection: upsert by code in chunks, never
 * deletes (a region left out of a newer list keeps its row and its older version).
 */
final readonly class RegionImporter
{
    private const int CHUNK = 2000;

    public function __construct(private ConnectionInterface $db) {}

    /**
     * @param  list<array{0: string, 1: string}>  $regions  code, name
     * @return array{inserted: int, updated: int}
     */
    public function import(array $regions, string $version): array
    {
        $known = array_flip(array_filter($this->db->table('regions')->pluck('code')->all(), is_string(...)));
        $report = ['inserted' => 0, 'updated' => 0];

        $this->db->transaction(function () use ($regions, $version, $known, &$report): void {
            foreach (array_chunk($regions, self::CHUNK) as $chunk) {
                $rows = [];

                foreach ($chunk as [$code, $name]) {
                    $rows[$code] = [
                        'code' => $code,
                        'parent_code' => RegionMatcher::parentOf($code),
                        'level' => RegionLevel::ofCode($code)->value,
                        'name' => $name,
                        'search_name' => SearchName::of($name),
                        'version' => $version,
                    ];

                    isset($known[$code]) ? $report['updated']++ : $report['inserted']++;
                }

                $this->db->table('regions')->upsert(array_values($rows), ['code'], ['parent_code', 'level', 'name', 'search_name', 'version']);
            }
        });

        return $report;
    }
}
