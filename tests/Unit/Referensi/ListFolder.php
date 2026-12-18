<?php

declare(strict_types=1);

namespace Tests\Unit\Referensi;

use App\Modules\Referensi\Import\BundledLists;
use Illuminate\Support\Facades\File;
use RuntimeException;

/**
 * Writes a folder in the layout of `database/reference` (lists plus manifests with matching counts and hash) so tests
 * can import small or changed lists. The committed fixtures in `tests/Fixtures/referensi` were written with it.
 */
final class ListFolder
{
    public const string FIXTURES = 'tests/Fixtures/referensi';

    /**
     * A fresh, empty folder under the system temp folder; removed with {@see self::remove()}.
     */
    public static function temporary(): string
    {
        $path = sys_get_temp_dir().'/spmb-referensi-'.bin2hex(random_bytes(6));
        File::ensureDirectoryExists($path);

        return $path;
    }

    /**
     * A temporary copy of the committed fixtures.
     */
    public static function copyOfFixtures(): string
    {
        $path = self::temporary();
        File::copyDirectory(base_path(self::FIXTURES), $path);

        return $path;
    }

    public static function remove(string $path): void
    {
        File::deleteDirectory($path);
    }

    /**
     * @param  list<array{0: string, 1: string}>  $regions
     */
    public static function writeRegions(string $path, string $version, array $regions): void
    {
        File::ensureDirectoryExists($path.'/'.BundledLists::WILAYAH);
        $file = $path.'/'.BundledLists::WILAYAH.'/wilayah.json.gz';
        self::writeList($file, $regions);

        $manifest = [
            'version' => $version,
            'description' => 'Test regions (real names, a small part of the bundled list).',
            'file' => 'wilayah.json.gz',
            'sha256' => hash_file('sha256', $file),
            'regions' => count($regions),
        ];

        foreach (BundledLists::LEVEL_COUNTS as $level => $key) {
            $manifest[$key] = count(array_filter($regions, static fn (array $region): bool => substr_count($region[0], '.') + 1 === $level));
        }

        self::writeManifest($path.'/'.BundledLists::WILAYAH, $manifest);
    }

    /**
     * @param  array<string, list<array<string, string>>>  $files  file name (without `.json.gz`) => school rows
     */
    public static function writeSchools(string $path, string $version, array $files): void
    {
        $folder = $path.'/'.BundledLists::SCHOOLS;
        File::ensureDirectoryExists($folder);
        $entries = [];

        foreach ($files as $name => $rows) {
            self::writeList("{$folder}/{$name}.json.gz", $rows);
            $levels = array_count_values(array_map(static fn (array $row): string => strtoupper($row['bentuk_pendidikan']), $rows));
            $entries[] = [
                'file' => "{$name}.json.gz",
                'province' => $name,
                'schools' => count($rows),
                'sd' => $levels['SD'] ?? 0,
                'mi' => $levels['MI'] ?? 0,
            ];
        }

        self::writeManifest($folder, [
            'version' => $version,
            'description' => 'Test schools (fictional).',
            'schools' => array_sum(array_column($entries, 'schools')),
            'files' => $entries,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public static function manifest(string $path, string $dataset): array
    {
        $manifest = json_decode((string) file_get_contents("{$path}/{$dataset}/manifest.json"), true, flags: JSON_THROW_ON_ERROR);

        if (! is_array($manifest)) {
            throw new RuntimeException('The manifest is not an object.');
        }

        /** @var array<string, mixed> $manifest */
        return $manifest;
    }

    /**
     * @param  array<string, mixed>  $manifest
     */
    public static function writeManifest(string $folder, array $manifest): void
    {
        file_put_contents($folder.'/manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n");
    }

    /**
     * @param  list<mixed>  $rows
     */
    public static function writeList(string $file, array $rows): void
    {
        file_put_contents($file, gzencode(json_encode($rows, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), 9));
    }
}
