<?php

declare(strict_types=1);

namespace App\Modules\Referensi\Import;

use App\Modules\Referensi\Enums\RegionLevel;
use JsonException;

/**
 * The reference lists that ship with SPMB (D-058, D-111), in `database/reference` (or `--path`):
 *  - `wilayah/`: wilayah.json.gz, a JSON array of [code, name], and manifest.json (version, sha256, counts per level);
 *  - `sekolah-sd-mi/`: one gzipped JSON array of schools per province and manifest.json (version, total, per file the
 *    number of schools, SD and MI).
 * Every read is checked against the manifest; a mismatch throws InvalidBundle before anything is written.
 */
final readonly class BundledLists
{
    public const string WILAYAH = 'wilayah';

    public const string SCHOOLS = 'sekolah-sd-mi';

    /** Manifest count key per region level. */
    public const array LEVEL_COUNTS = [1 => 'provinces', 2 => 'regencies', 3 => 'districts', 4 => 'villages'];

    public function __construct(private string $path) {}

    public function path(): string
    {
        return $this->path;
    }

    /**
     * @return array{version: string, file: string, sha256: string, regions: int, provinces: int, regencies: int, districts: int, villages: int}
     */
    public function regionManifest(): array
    {
        $data = $this->manifest(self::WILAYAH);

        foreach (['file', 'sha256'] as $key) {
            if (! is_string($data[$key] ?? null) || $data[$key] === '') {
                throw InvalidBundle::because(self::WILAYAH, "the manifest has no {$key}.");
            }
        }

        $counts = [];

        foreach (['regions', ...self::LEVEL_COUNTS] as $key) {
            if (! is_int($data[$key] ?? null)) {
                throw InvalidBundle::because(self::WILAYAH, "the manifest has no count [{$key}].");
            }

            $counts[$key] = $data[$key];
        }

        /** @var array{file: string, sha256: string} $data */
        return [
            'version' => $this->version(self::WILAYAH, $data),
            'file' => $data['file'],
            'sha256' => $data['sha256'],
            'regions' => $counts['regions'],
            'provinces' => $counts['provinces'],
            'regencies' => $counts['regencies'],
            'districts' => $counts['districts'],
            'villages' => $counts['villages'],
        ];
    }

    /**
     * @return array{version: string, schools: int, files: list<array{file: string, province: string, schools: int, sd: int, mi: int}>}
     */
    public function schoolManifest(): array
    {
        $data = $this->manifest(self::SCHOOLS);

        if (! is_int($data['schools'] ?? null) || ! is_array($data['files'] ?? null) || $data['files'] === []) {
            throw InvalidBundle::because(self::SCHOOLS, 'the manifest has no school count or no files.');
        }

        $files = [];

        foreach ($data['files'] as $entry) {
            if (! is_array($entry) || ! is_string($entry['file'] ?? null) || ! is_string($entry['province'] ?? null)
                || ! is_int($entry['schools'] ?? null) || ! is_int($entry['sd'] ?? null) || ! is_int($entry['mi'] ?? null)
                || preg_match('/\A[a-z0-9-]+\.json\.gz\z/', $entry['file']) !== 1) {
                throw InvalidBundle::because(self::SCHOOLS, 'the manifest has a damaged file entry.');
            }

            $files[] = ['file' => $entry['file'], 'province' => $entry['province'], 'schools' => $entry['schools'], 'sd' => $entry['sd'], 'mi' => $entry['mi']];
        }

        $sum = array_sum(array_column($files, 'schools'));

        if ($sum !== $data['schools']) {
            throw InvalidBundle::because(self::SCHOOLS, sprintf('the manifest files add up to %d schools, not %d.', $sum, $data['schools']));
        }

        return ['version' => $this->version(self::SCHOOLS, $data), 'schools' => $data['schools'], 'files' => $files];
    }

    /**
     * The region list, checked against its manifest (sha256, total and count per level).
     *
     * @return list<array{0: string, 1: string}> code, name
     */
    public function regions(): array
    {
        $manifest = $this->regionManifest();
        $file = $this->path.'/'.self::WILAYAH.'/'.$manifest['file'];

        if (! is_file($file)) {
            throw InvalidBundle::because(self::WILAYAH, "the file {$manifest['file']} is missing.");
        }

        if (! hash_equals($manifest['sha256'], (string) hash_file('sha256', $file))) {
            throw InvalidBundle::because(self::WILAYAH, "the checksum of {$manifest['file']} does not match the manifest.");
        }

        $rows = [];
        $counts = array_fill(1, 4, 0);

        foreach ($this->read(self::WILAYAH, $file) as $row) {
            if (! is_array($row) || ! is_string($row[0] ?? null) || ! is_string($row[1] ?? null)
                || preg_match('/\A\d{2}(?:\.\d{2}(?:\.\d{2}(?:\.\d{4})?)?)?\z/', $row[0]) !== 1 || trim($row[1]) === '') {
                throw InvalidBundle::because(self::WILAYAH, 'the file has a damaged row ('.json_encode($row).').');
            }

            $counts[RegionLevel::ofCode($row[0])->value]++;
            $rows[] = [$row[0], trim($row[1])];
        }

        if (count($rows) !== $manifest['regions']) {
            throw InvalidBundle::because(self::WILAYAH, sprintf('the file has %d regions, the manifest says %d.', count($rows), $manifest['regions']));
        }

        foreach (self::LEVEL_COUNTS as $level => $key) {
            if ($counts[$level] !== $manifest[$key]) {
                throw InvalidBundle::because(self::WILAYAH, sprintf('the file has %d %s, the manifest says %d.', $counts[$level], $key, $manifest[$key]));
            }
        }

        return $rows;
    }

    /**
     * The schools of one manifest file, checked against the manifest (number of schools, SD and MI).
     *
     * @param  array{file: string, province: string, schools: int, sd: int, mi: int}  $entry
     * @return list<array<string, mixed>>
     */
    public function schools(array $entry): array
    {
        $file = $this->path.'/'.self::SCHOOLS.'/'.$entry['file'];

        if (! is_file($file)) {
            throw InvalidBundle::because(self::SCHOOLS, "the file {$entry['file']} is missing.");
        }

        $rows = [];
        $levels = ['SD' => 0, 'MI' => 0];

        foreach ($this->read(self::SCHOOLS, $file) as $row) {
            if (! is_array($row)) {
                throw InvalidBundle::because(self::SCHOOLS, "{$entry['file']} has a damaged row.");
            }

            /** @var array<string, mixed> $row */
            $level = is_string($row['bentuk_pendidikan'] ?? null) ? strtoupper(trim($row['bentuk_pendidikan'])) : '';

            if (isset($levels[$level])) {
                $levels[$level]++;
            }

            $rows[] = $row;
        }

        $found = ['schools' => count($rows), 'sd' => $levels['SD'], 'mi' => $levels['MI']];

        foreach ($found as $key => $count) {
            if ($count !== $entry[$key]) {
                throw InvalidBundle::because(self::SCHOOLS, sprintf('%s has %d %s, the manifest says %d.', $entry['file'], $count, $key === 'schools' ? 'schools' : strtoupper($key), $entry[$key]));
            }
        }

        return $rows;
    }

    /**
     * Reads every school file once to check it against the manifest, so a damaged list is refused before any write.
     */
    public function verifySchools(): void
    {
        foreach ($this->schoolManifest()['files'] as $entry) {
            $this->schools($entry);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function manifest(string $dataset): array
    {
        $file = $this->path.'/'.$dataset.'/manifest.json';

        if (! is_file($file)) {
            throw InvalidBundle::because($dataset, "the manifest {$file} is missing.");
        }

        try {
            $data = json_decode((string) file_get_contents($file), true, 8, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw InvalidBundle::because($dataset, 'the manifest is not valid JSON.');
        }

        if (! is_array($data)) {
            throw InvalidBundle::because($dataset, 'the manifest is not a JSON object.');
        }

        /** @var array<string, mixed> $data */
        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function version(string $dataset, array $data): string
    {
        $version = $data['version'] ?? null;

        if (! is_string($version) || trim($version) === '') {
            throw InvalidBundle::because($dataset, 'the manifest has no version.');
        }

        return trim($version);
    }

    /**
     * @return list<mixed>
     */
    private function read(string $dataset, string $file): array
    {
        $json = @gzdecode((string) file_get_contents($file));

        if ($json === false) {
            throw InvalidBundle::because($dataset, basename($file).' is not a valid gzip file.');
        }

        try {
            $data = json_decode($json, true, 16, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw InvalidBundle::because($dataset, basename($file).' is not valid JSON.');
        }

        if (! is_array($data) || ! array_is_list($data)) {
            throw InvalidBundle::because($dataset, basename($file).' is not a JSON list.');
        }

        return $data;
    }
}
