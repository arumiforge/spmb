<?php

declare(strict_types=1);

namespace Tests\Support\Presets;

use Illuminate\Support\Facades\File;
use stdClass;

/**
 * Preset files for tests: the fixtures in this folder, or a file written from an array for one test.
 */
final class PresetFiles
{
    /** Fixture that switches modules: on `contoh-satu` (with core `pengaturan`), so `contoh-dua` goes off. */
    public static function modules(): string
    {
        return __DIR__.'/modul/preset.json';
    }

    /**
     * Writes `$data` as JSON (or `$data` as is when a string) to a temporary preset file and returns its path.
     *
     * @param  array<string, mixed>|string  $data
     */
    public static function write(array|string $data, string $name = 'uji'): string
    {
        $directory = sys_get_temp_dir().'/spmb-presets/'.uniqid('', true).'/'.$name;
        File::ensureDirectoryExists($directory);
        $path = $directory.'/preset.json';
        File::put($path, is_string($data) ? $data : json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));

        return $path;
    }

    /** A 1x1 PNG image. */
    public static function png(string $colour = 'red'): string
    {
        return base64_decode($colour === 'red'
            ? 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADElEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC'
            : 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADElEQVR4nGNgYPgPAAEDAQAIicLsAAAAAElFTkSuQmCC', true);
    }

    /**
     * Writes a temporary preset file with `$files` (file name => contents) in its assets folder.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, string>  $files
     */
    public static function withAssets(array $data, array $files, string $name = 'uji'): string
    {
        $path = self::write($data, $name);
        File::ensureDirectoryExists(dirname($path).'/assets');

        foreach ($files as $file => $contents) {
            File::put(dirname($path).'/assets/'.$file, $contents);
        }

        return $path;
    }

    /** A minimal PDF file (enough for its type to be recognised). */
    public static function pdf(string $text = 'contoh'): string
    {
        return "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\n% {$text}\ntrailer << /Root 1 0 R >>\n%%EOF\n";
    }

    /**
     * A preset with every R8 section: two academic years, a class with a statement of its own, a statement for every
     * class, two waves and a document type with an example file (`assets/formulir.pdf`, see withAssets()).
     *
     * @return array<string, mixed>
     */
    public static function lists(): array
    {
        return [
            'version' => 1,
            'settings' => new stdClass,
            'academic_years' => [
                ['code' => '2027/2028', 'name' => 'Tahun Ajaran 2027/2028', 'starts_on' => '2027-07-12', 'ends_on' => '2028-06-30', 'status' => 'active', 'is_current' => true],
                ['code' => '2028/2029', 'name' => 'Tahun Ajaran 2028/2029', 'status' => 'draft', 'is_current' => false],
            ],
            'classes' => [
                ['code' => 1, 'name' => 'Kelas Uji', 'is_active' => true, 'sort_order' => 1, 'statements' => [
                    ['code' => 'siap', 'text' => 'Saya siap belajar.', 'is_required' => true, 'is_active' => true, 'sort_order' => 1],
                ]],
            ],
            'statements' => [
                ['code' => 'data_benar', 'text' => 'Data yang saya isi benar.', 'is_required' => true, 'is_active' => true, 'sort_order' => 1],
            ],
            'waves' => ['2027/2028' => [
                ['number' => 1, 'name' => 'Gelombang 1', 'opens_at' => '2027-01-04 08:00', 'closes_at' => '2027-02-27 23:59', 'quota' => 50, 'quota_mode' => 'close', 'is_active' => true],
                ['number' => 2, 'name' => 'Gelombang 2', 'opens_at' => '2027-03-01 08:00', 'closes_at' => '2027-04-30 23:59', 'quota_mode' => 'none', 'is_active' => true],
            ]],
            'document_types' => [
                [
                    'code' => 'formulir', 'name' => 'Formulir', 'kind' => 'upload', 'in_form' => true, 'due_self' => 'registration',
                    'due_assisted' => 'registration', 'show_on_card' => false, 'is_required' => true, 'may_follow' => false,
                    'max_size_kb' => 2048, 'extensions' => 'pdf', 'template' => 'assets/formulir.pdf', 'template_enabled' => true,
                    'template_label' => 'Unduh formulir', 'sort_order' => 1, 'is_active' => true,
                ],
            ],
        ];
    }
}
