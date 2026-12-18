<?php

declare(strict_types=1);

use App\Modules\Referensi\Import\BundledLists;
use App\Modules\Referensi\Import\InvalidBundle;
use Illuminate\Support\Facades\File;
use Tests\Unit\Referensi\FixtureLists;
use Tests\Unit\Referensi\ListFolder;

/**
 * @return list<mixed>
 */
function decodedList(string $file): array
{
    $rows = json_decode((string) gzdecode((string) file_get_contents($file)), true, flags: JSON_THROW_ON_ERROR);
    assert(is_array($rows) && array_is_list($rows));

    return $rows;
}

/**
 * @return array<string, array{0: array<string, mixed>}> one data set per file (read before the application boots)
 */
function bundledSchoolFiles(): array
{
    $manifest = ListFolder::manifest(dirname(__DIR__, 3).'/database/reference', BundledLists::SCHOOLS);
    $files = [];

    foreach ($manifest['files'] as $entry) {
        $files[$entry['file']] = [$entry];
    }

    return $files;
}

function changeManifest(string $path, string $dataset, Closure $change): void
{
    ListFolder::writeManifest("{$path}/{$dataset}", $change(ListFolder::manifest($path, $dataset)));
}

describe('the bundled lists', function (): void {
    it('has a region list that matches its manifest', function (): void {
        $path = database_path('reference');
        $manifest = ListFolder::manifest($path, BundledLists::WILAYAH);
        $file = "{$path}/wilayah/{$manifest['file']}";
        $rows = decodedList($file);
        $levels = array_count_values(array_map(static fn (array $row): int => substr_count((string) $row[0], '.') + 1, $rows));

        expect(hash_file('sha256', $file))->toBe($manifest['sha256'])
            ->and(count($rows))->toBe($manifest['regions'])
            ->and($levels)->toBe([1 => $manifest['provinces'], 2 => $manifest['regencies'], 3 => $manifest['districts'], 4 => $manifest['villages']])
            ->and(count(array_unique(array_column($rows, 0))))->toBe(count($rows))
            ->and(new BundledLists($path)->regions())->toHaveCount($manifest['regions']);
    });

    it('lists every school file in the manifest', function (): void {
        $path = database_path('reference');
        $manifest = ListFolder::manifest($path, BundledLists::SCHOOLS);
        $onDisk = array_map(basename(...), File::glob("{$path}/sekolah-sd-mi/*.json.gz"));
        sort($onDisk);
        $listed = array_column($manifest['files'], 'file');
        sort($listed);

        expect($manifest['files'])->toHaveCount(38)
            ->and($listed)->toBe($onDisk)
            ->and(array_sum(array_column($manifest['files'], 'schools')))->toBe($manifest['schools'])
            ->and(array_sum(array_column($manifest['files'], 'sd')) + array_sum(array_column($manifest['files'], 'mi')))->toBe($manifest['schools']);
    });

    it('has school files that match their manifest entry', function (array $entry): void {
        $rows = decodedList(database_path("reference/sekolah-sd-mi/{$entry['file']}"));
        $levels = array_count_values(array_map(static fn (array $row): string => strtoupper((string) $row['bentuk_pendidikan']), $rows));

        expect(count($rows))->toBe($entry['schools'])
            ->and($levels['SD'] ?? 0)->toBe($entry['sd'])
            ->and($levels['MI'] ?? 0)->toBe($entry['mi'])
            ->and(new BundledLists(database_path('reference'))->schools($entry))->toHaveCount($entry['schools']);
    })->with(bundledSchoolFiles(...));
});

describe('the test fixtures', function (): void {
    it('are written from the fixture data', function (): void {
        $path = ListFolder::temporary();

        try {
            FixtureLists::write($path);

            foreach (File::allFiles($path) as $file) {
                expect(base_path(ListFolder::FIXTURES.'/'.$file->getRelativePathname()))->toBeFile()
                    ->and(hash_file('sha256', base_path(ListFolder::FIXTURES.'/'.$file->getRelativePathname())))->toBe(hash_file('sha256', $file->getPathname()));
            }
        } finally {
            ListFolder::remove($path);
        }
    });
});

describe('a damaged list', function (): void {
    beforeEach(function (): void {
        $this->path = ListFolder::copyOfFixtures();
        $this->lists = new BundledLists($this->path);
    });

    afterEach(function (): void {
        ListFolder::remove($this->path);
    });

    it('is refused when the region file does not match its checksum', function (): void {
        ListFolder::writeList("{$this->path}/wilayah/wilayah.json.gz", [...FixtureLists::REGIONS, ['33.04.01.2003', 'Gumelem Wetan']]);

        expect(fn () => $this->lists->regions())->toThrow(InvalidBundle::class, 'The bundled list [wilayah] cannot be imported: the checksum of wilayah.json.gz does not match the manifest.');
    });

    it('is refused when a region count does not match', function (string $key, string $message): void {
        changeManifest($this->path, 'wilayah', static fn (array $manifest): array => [...$manifest, $key => $manifest[$key] + 1]);

        expect(fn () => $this->lists->regions())->toThrow(InvalidBundle::class, $message);
    })->with([
        ['regions', 'the file has 22 regions, the manifest says 23.'],
        ['villages', 'the file has 8 villages, the manifest says 9.'],
    ]);

    it('is refused when the region manifest is missing or has no version', function (): void {
        changeManifest($this->path, 'wilayah', static fn (array $manifest): array => array_diff_key($manifest, ['version' => true]));

        expect(fn () => $this->lists->regionManifest())->toThrow(InvalidBundle::class, 'the manifest has no version.');

        File::delete("{$this->path}/wilayah/manifest.json");

        expect(fn () => $this->lists->regionManifest())->toThrow(InvalidBundle::class, 'is missing.');
    });

    it('is refused when a school count does not match', function (string $key, int $add, string $message): void {
        changeManifest($this->path, 'sekolah-sd-mi', static function (array $manifest) use ($key, $add): array {
            $manifest['files'][0][$key] += $add;
            $manifest['schools'] += $key === 'schools' ? $add : 0;

            return $manifest;
        });

        expect(fn () => $this->lists->verifySchools())->toThrow(InvalidBundle::class, $message);
    })->with([
        'schools' => ['schools', 1, 'jawa-tengah.json.gz has 7 schools, the manifest says 8.'],
        'sd' => ['sd', -1, 'jawa-tengah.json.gz has 4 SD, the manifest says 3.'],
        'mi' => ['mi', 1, 'jawa-tengah.json.gz has 3 MI, the manifest says 4.'],
    ]);

    it('is refused when the school files do not add up to the total', function (): void {
        changeManifest($this->path, 'sekolah-sd-mi', static fn (array $manifest): array => [...$manifest, 'schools' => 10]);

        expect(fn () => $this->lists->schoolManifest())->toThrow(InvalidBundle::class, 'the manifest files add up to 9 schools, not 10.');
    });

    it('is refused when a school file is missing or damaged', function (): void {
        file_put_contents("{$this->path}/sekolah-sd-mi/dki-jakarta.json.gz", 'not gzip');

        expect(fn () => $this->lists->verifySchools())->toThrow(InvalidBundle::class, 'dki-jakarta.json.gz is not a valid gzip file.');

        File::delete("{$this->path}/sekolah-sd-mi/dki-jakarta.json.gz");

        expect(fn () => $this->lists->verifySchools())->toThrow(InvalidBundle::class, 'the file dki-jakarta.json.gz is missing.');
    });
});
