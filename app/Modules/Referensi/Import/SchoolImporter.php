<?php

declare(strict_types=1);

namespace App\Modules\Referensi\Import;

use App\Modules\Referensi\Enums\SchoolLevel;
use App\Modules\Referensi\Enums\SchoolStatus;
use App\Modules\Referensi\Support\SearchName;
use DateTimeInterface;
use Illuminate\Database\Connection;
use Illuminate\Support\Arr;

/**
 * Loads SD and MI from the bundled list into `schools_reference` through the owner connection (D-057, D-058, D-211):
 *  - a row is matched by NPSN, else by name + district + regency (a name match with an NPSN only counts for a school
 *    kept without one); a match is updated, anything else inserted;
 *  - nothing is deleted and `is_active` is never written (a school switched off stays off);
 *  - an empty cell never wipes a stored value (also a region code the matcher could not find this time);
 *  - temporary numbers (`NP…`) and anything else that is not 8 digits are not NPSNs: stored empty, matched by name;
 *  - region codes come from the names (RegionMatcher); the names are stored as the source wrote them.
 *
 * Existing rows are read once (id, NPSN, name key) and every write is a chunked statement, so the whole list
 * (177,000 schools) needs no query per row.
 */
final class SchoolImporter
{
    public const string SOURCE = 'bundled';

    private const int CHUNK = 1000;

    /** Columns an import may fill; an empty value never overwrites a stored one. */
    private const array OPTIONAL = [
        'npsn', 'status',
        'province_code', 'regency_code', 'district_code', 'village_code',
        'province_name', 'regency_name', 'district_name', 'village_name',
    ];

    /** @var array<string, int> id by NPSN */
    private array $byNpsn = [];

    /** @var array<string, array{id: int, npsn: string|null}> by name key */
    private array $byKey = [];

    /** @var array<int, true> ids inserted by this run */
    private array $inserted = [];

    /** @var array<int, true> ids of existing rows updated by this run */
    private array $updated = [];

    private int $skipped = 0;

    private int $duplicates = 0;

    private int $unmatched = 0;

    public function __construct(
        private readonly Connection $db,
        private readonly RegionMatcher $matcher,
        private readonly string $version,
        private readonly DateTimeInterface $now,
    ) {
        foreach ($this->db->table('schools_reference')->select(['id', 'npsn', 'name', 'district_name', 'regency_name'])->orderBy('id')->cursor() as $row) {
            /** @var object{id: int, npsn: string|null, name: string, district_name: string|null, regency_name: string|null} $row */
            $this->remember((int) $row->id, $row->npsn, $row->name, $row->district_name, $row->regency_name);
        }
    }

    /**
     * The key of a school without NPSN: its name, district and regency, cleaned (prefixes, case, marks), so
     * "Kec. Banjarmangu" / "Banjarmangu" and "Kab. Banjarnegara" / "Kabupaten Banjarnegara" meet.
     */
    public static function nameKey(string $name, ?string $district, ?string $regency): string
    {
        [$districtName] = RegionMatcher::normalise(3, (string) $district);
        [$regencyName, $kind] = RegionMatcher::normalise(2, (string) $regency);
        $regencyKey = $regencyName === '' ? '' : ($kind ?? 'kabupaten').' '.$regencyName;

        return SearchName::of($name).'|'.SearchName::of($districtName).'|'.SearchName::of($regencyKey);
    }

    /**
     * Not an NPSN unless it is 8 digits: `NP…` numbers are temporary (D-058).
     */
    public static function npsn(mixed $value): ?string
    {
        $value = is_scalar($value) ? (string) preg_replace('/\s+/', '', (string) $value) : '';

        return preg_match('/\A\d{8}\z/', $value) === 1 ? $value : null;
    }

    /**
     * Imports the rows of one file (keys as in the bundled list: npsn, nama, bentuk_pendidikan, status_sekolah,
     * desa, kecamatan, kabupaten, provinsi).
     *
     * @param  list<array<string, mixed>>  $rows
     */
    public function import(array $rows): void
    {
        /** @var list<array<string, mixed>> $inserts */
        $inserts = [];
        /** @var array<int, array<string, mixed>> $updates by id */
        $updates = [];
        /** @var array<string, int> $newByNpsn index in $inserts */
        $newByNpsn = [];
        /** @var array<string, int> $newByKey index in $inserts */
        $newByKey = [];

        foreach ($rows as $row) {
            $record = $this->record($row);

            if ($record === null) {
                $this->skipped++;

                continue;
            }

            /** @var string|null $npsn */
            $npsn = $record['npsn'];
            $key = self::nameKey((string) $this->text($record['name']), $this->text($record['district_name']), $this->text($record['regency_name']));
            $id = $this->existing($npsn, $key);

            if ($id !== null) {
                $this->duplicates += isset($updates[$id]) ? 1 : 0;
                $updates[$id] = isset($updates[$id]) ? $this->merge($updates[$id], $record) : $record;

                if ($npsn !== null) {
                    $this->byNpsn[$npsn] = $id;
                }

                continue;
            }

            $index = $npsn !== null ? ($newByNpsn[$npsn] ?? null) : null;
            $index ??= isset($newByKey[$key]) && ($npsn === null || $inserts[$newByKey[$key]]['npsn'] === null) ? $newByKey[$key] : null;

            if ($index !== null) {
                $this->duplicates++;
                $inserts[$index] = $this->merge($inserts[$index], $record);
            } else {
                $index = count($inserts);
                $inserts[] = $record + ['created_at' => $this->now];
            }

            $newByKey[$key] = $index;

            if (is_string($inserts[$index]['npsn'])) {
                $newByNpsn[$inserts[$index]['npsn']] = $index;
            }
        }

        $this->update($updates);
        $this->insert($inserts);
    }

    /**
     * @return array{inserted: int, updated: int, skipped: int, duplicates: int, unmatched: int}
     */
    public function report(): array
    {
        return [
            'inserted' => count($this->inserted),
            'updated' => count($this->updated),
            'skipped' => $this->skipped,
            'duplicates' => $this->duplicates,
            'unmatched' => $this->unmatched,
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>|null null when the row has no name or is not an SD or MI
     */
    private function record(array $row): ?array
    {
        $name = $this->text($row['nama'] ?? null);
        $level = match (strtoupper((string) $this->text($row['bentuk_pendidikan'] ?? null))) {
            'SD' => SchoolLevel::Sd,
            'MI' => SchoolLevel::Mi,
            default => null,
        };

        if ($name === null || $level === null) {
            return null;
        }

        $names = [
            'province' => $this->text($row['provinsi'] ?? null),
            'regency' => $this->text($row['kabupaten'] ?? null),
            'district' => $this->text($row['kecamatan'] ?? null),
            'village' => $this->text($row['desa'] ?? null),
        ];
        $codes = $this->matcher->match($names['province'], $names['regency'], $names['district'], $names['village']);

        if ($codes['village'] === null) {
            $this->unmatched++;
        }

        return [
            'npsn' => self::npsn($row['npsn'] ?? null),
            'name' => $name,
            'search_name' => SearchName::of($name),
            'level' => $level->value,
            'status' => match (strtoupper((string) $this->text($row['status_sekolah'] ?? null))) {
                'NEGERI' => SchoolStatus::Negeri->value,
                'SWASTA' => SchoolStatus::Swasta->value,
                default => null,
            },
            'province_code' => $codes['province'],
            'regency_code' => $codes['regency'],
            'district_code' => $codes['district'],
            'village_code' => $codes['village'],
            'province_name' => $names['province'],
            'regency_name' => $names['regency'],
            'district_name' => $names['district'],
            'village_name' => $names['village'],
            'source' => self::SOURCE,
            'version' => $this->version,
            'updated_at' => $this->now,
        ];
    }

    /**
     * The id of the stored school this record is: by NPSN, else by name key (with an NPSN only a school kept without
     * one, never a school with another NPSN).
     */
    private function existing(?string $npsn, string $key): ?int
    {
        if ($npsn !== null && isset($this->byNpsn[$npsn])) {
            return $this->byNpsn[$npsn];
        }

        $found = $this->byKey[$key] ?? null;

        if ($found === null || ($npsn !== null && $found['npsn'] !== null)) {
            return null;
        }

        if ($npsn !== null) {
            $this->byKey[$key]['npsn'] = $npsn;
        }

        return $found['id'];
    }

    /**
     * @param  array<int, array<string, mixed>>  $updates
     */
    private function update(array $updates): void
    {
        if ($updates === []) {
            return;
        }

        $set = ['name', 'search_name', 'level', 'source', 'version', 'updated_at'];

        foreach (self::OPTIONAL as $column) {
            $set[$column] = $this->db->raw(sprintf('COALESCE(excluded.%1$s, schools_reference.%1$s)', $column));
        }

        foreach (array_chunk($updates, self::CHUNK, true) as $chunk) {
            $rows = [];

            foreach ($chunk as $id => $record) {
                $rows[] = ['id' => $id] + $record;
                $this->updated[$id] = true;
            }

            $this->db->table('schools_reference')->upsert($rows, ['id'], $set);
        }
    }

    /**
     * Inserts new schools and remembers their ids, so a later file can match them.
     *
     * @param  list<array<string, mixed>>  $inserts
     */
    private function insert(array $inserts): void
    {
        foreach (array_chunk($inserts, self::CHUNK) as $chunk) {
            $chunk = array_map(static function (array $record): array {
                ksort($record);

                return $record;
            }, $chunk);
            $query = $this->db->table('schools_reference');
            $sql = $query->getGrammar()->compileInsert($query, $chunk).' returning id, npsn, name, district_name, regency_name';

            foreach ($this->db->select($sql, $query->cleanBindings(Arr::flatten($chunk, 1))) as $row) {
                /** @var object{id: int, npsn: string|null, name: string, district_name: string|null, regency_name: string|null} $row */
                $this->inserted[(int) $row->id] = true;
                $this->remember((int) $row->id, $row->npsn, $row->name, $row->district_name, $row->regency_name);
            }
        }
    }

    private function remember(int $id, ?string $npsn, string $name, ?string $district, ?string $regency): void
    {
        if ($npsn !== null && $npsn !== '') {
            $this->byNpsn[$npsn] = $id;
        }

        $key = self::nameKey($name, $district, $regency);

        // Several stored schools with one key: keep one without NPSN if there is one (the only kind a name may match).
        if (! isset($this->byKey[$key]) || ($this->byKey[$key]['npsn'] !== null && ($npsn === null || $npsn === ''))) {
            $this->byKey[$key] = ['id' => $id, 'npsn' => $npsn === '' ? null : $npsn];
        }
    }

    /**
     * A later record over an earlier one: its values win, except empty ones.
     *
     * @param  array<string, mixed>  $earlier
     * @param  array<string, mixed>  $later
     * @return array<string, mixed>
     */
    private function merge(array $earlier, array $later): array
    {
        foreach ($later as $column => $value) {
            if ($value !== null) {
                $earlier[$column] = $value;
            }
        }

        return $earlier;
    }

    private function text(mixed $value): ?string
    {
        if (! is_scalar($value)) {
            return null;
        }

        $text = trim((string) preg_replace('/\s+/u', ' ', (string) $value));

        return $text === '' ? null : $text;
    }
}
