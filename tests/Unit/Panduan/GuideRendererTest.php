<?php

declare(strict_types=1);

use App\Modules\Panduan\Support\GuidePart;
use App\Modules\Panduan\Support\GuideRenderer;

/*
 * GuideRenderer (D-263): guide Markdown becomes safe HTML split into searchable parts.
 */

function panduanFixture(string $page, string $markdown): GuideRenderer
{
    $directory = sys_get_temp_dir().'/panduan-'.bin2hex(random_bytes(6));
    $path = $directory.'/'.$page.'.md';

    @mkdir(dirname($path), 0777, true);
    file_put_contents($path, $markdown);

    return new GuideRenderer($directory);
}

it('never renders raw HTML or unsafe links', function (): void {
    $renderer = panduanFixture('aman', <<<'MD'
        ## Bagian

        <script>alert('x')</script>

        <img src="x" onerror="alert(1)">

        [Klik](javascript:alert(1)) dan [data](data:text/html;base64,PHNjcmlwdD4=)
        MD);

    $html = implode('', array_map(static fn (GuidePart $part): string => $part->html, $renderer->parts('aman')));

    expect($html)->not->toContain('<script')
        ->and($html)->not->toContain('<img')
        ->and($html)->not->toContain('onerror')
        ->and($html)->not->toContain('javascript:')
        ->and($html)->not->toContain('data:text/html')
        ->and($html)->toContain('Klik');
});

it('resolves route links and unwraps links to pages that do not exist', function (): void {
    $renderer = panduanFixture('tautan', "## Bagian\n\nBuka [profil](route:profil#sandi) atau [nanti](route:belum-ada.halaman).\n");

    $html = $renderer->parts('tautan')[0]->html;

    expect($html)->toContain('<a href="'.route('profil', [], false).'#sandi">profil</a>')
        ->and($html)->toContain('atau nanti.')
        ->and($html)->not->toContain('route:');
});

it('splits a page at its second-level headings with prefixed anchors', function (): void {
    $renderer = panduanFixture('bab/isi', "Pembuka singkat.\n\n# Judul Satu\n\nIsi satu.\n\n### Rincian\n\nLebih rinci.\n\n## Judul Dua & Tiga\n\nIsi dua.\n");

    $parts = $renderer->parts('bab/isi', 'contoh');

    expect(array_map(static fn (GuidePart $part): string => $part->id, $parts))->toBe(['contoh', 'contoh-judul-satu', 'contoh-judul-dua-tiga'])
        ->and($parts[0]->title)->toBeNull()
        ->and($parts[1]->title)->toBe('Judul Satu')
        ->and($parts[1]->html)->toContain('<h4>Rincian</h4>')
        ->and($parts[2]->title)->toBe('Judul Dua & Tiga');
});

it('refuses page names outside the guide folder', function (string $page): void {
    expect(GuideRenderer::validPage($page))->toBeFalse()
        ->and((new GuideRenderer)->parts($page))->toBe([]);
})->with(['../.env', '/etc/passwd', 'peran/../../x', 'Peran/Admin', '']);
