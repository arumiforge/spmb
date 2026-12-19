<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Modules\Panduan\Support\GuideRenderer;
use App\Platform\Modules\ModuleRegistry;
use Illuminate\Support\Facades\Route;

/*
 * The guide files behind /admin/panduan (D-263): every section a module declares has its page, every role has an
 * intro, and every `route:` link names a page that exists (or one a sibling module of this stage is adding).
 */

/** Route names guide pages may link to before their module registers them (the link shows as plain text until then). */
const PANDUAN_PENDING_ROUTES = [
    'situs-admin.beranda', 'situs-admin.halaman', 'situs-admin.tanya-jawab', 'situs-admin.berita-singkat',
    'situs-admin.popup', 'situs-admin.footer', 'pengunjung', 'statistik', 'riwayat', 'riwayat.pendaftaran',
];

/** @return list<string> */
function panduanGuideFiles(): array
{
    $root = app_path('Modules/Panduan/Guide');
    $files = [];

    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)) as $file) {
        if ($file instanceof SplFileInfo && $file->getExtension() === 'md') {
            $files[] = $file->getPathname();
        }
    }

    sort($files);

    return $files;
}

it('has a guide page for every section of every registered module', function (): void {
    $renderer = new GuideRenderer;
    $missing = [];

    foreach (resolve(ModuleRegistry::class)->all() as $key => $module) {
        foreach ($module->guideSections() as $section) {
            // Test modules (tests/Support/Modules) describe pages that only exist in their own tests.
            if (str_starts_with($section->page, 'contoh-')) {
                continue;
            }

            if (! $renderer->exists($section->page)) {
                $missing[] = "{$key}: {$section->page}";
            }

            expect($renderer->parts($section->page, $section->key))->not->toBeEmpty();
        }
    }

    expect($missing)->toBe([]);
});

it('has an intro for every school role that starts with what the role can do', function (SchoolRole $role): void {
    $renderer = new GuideRenderer;
    $parts = $renderer->parts('peran/'.$role->value);

    expect($renderer->exists('peran/'.$role->value))->toBeTrue()
        ->and($parts)->not->toBeEmpty()
        ->and($parts[0]->title)->toBe('Apa yang bisa Anda lakukan');
})->with(fn (): array => array_map(static fn (SchoolRole $role): array => [$role], SchoolRole::cases()));

it('uses unique section keys across modules', function (): void {
    $keys = [];

    foreach (resolve(ModuleRegistry::class)->all() as $module) {
        foreach ($module->guideSections() as $section) {
            $keys[] = $section->key;
        }
    }

    expect($keys)->toBe(array_values(array_unique($keys)));
});

it('links only to known pages', function (): void {
    $unknown = [];

    foreach (panduanGuideFiles() as $file) {
        preg_match_all('/\]\(route:([A-Za-z0-9._-]+)/', (string) file_get_contents($file), $matches);

        foreach ($matches[1] as $name) {
            if (! Route::has($name) && ! in_array($name, PANDUAN_PENDING_ROUTES, true)) {
                $unknown[] = basename(dirname($file)).'/'.basename($file).': '.$name;
            }
        }
    }

    expect($unknown)->toBe([]);
});

it('never hard-codes a school in a guide file', function (): void {
    foreach (panduanGuideFiles() as $file) {
        $text = (string) file_get_contents($file);

        // Schools are named through {nama_sekolah}; no domains, raw HTML or links to other sites.
        expect($text)->not->toMatch('/\]\(https?:/')
            ->and($text)->not->toMatch('/\.(com|id|sch\.id|test|localhost)\b/')
            ->and($text)->not->toMatch('/<[a-z]+[\s>]/i');
    }
});
