<?php

declare(strict_types=1);

use App\Pdf\Archive\PdfArchive;
use App\Pdf\Archive\PdfArchiver;
use App\Pdf\Samples\SampleDocument;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Pdf\Support\FakePdfDriver;

beforeEach(function (): void {
    config([
        'pdf.default_engine' => 'gotenberg',
        'pdf.fallback' => ['gotenberg', 'mpdf'],
        'pdf.allowed_engines' => ['gotenberg', 'mpdf'],
    ]);
    FakePdfDriver::bind();
});

it('never shows one school its neighbour\'s archived PDFs, row or file', function (): void {
    $a = school('a');
    $archive = resolve(PdfArchiver::class)->archive(SampleDocument::make(type: 'proof'));
    $pathInA = Storage::disk('school')->path($archive->path);

    $b = school('b');

    expect(PdfArchive::query()->count())->toBe(0)
        ->and(DB::connection('tenant')->table('pdf_archive')->where('sha256', $archive->sha256)->exists())->toBeFalse()
        ->and(Storage::disk('school')->exists($archive->path))->toBeFalse()
        ->and(Storage::disk('school')->allFiles())->toBe([])
        ->and(Storage::disk('school')->path($archive->path))->toContain($b->id)->not->toBe($pathInA)
        ->and(resolve(PdfArchiver::class)->verify($archive))->toBeFalse()
        ->and(fn () => Storage::disk('school')->get('../'.$a->id.'/'.$archive->path))->toThrow(Throwable::class);

    school('a');

    expect(PdfArchive::query()->sole()->sha256)->toBe($archive->sha256)
        ->and(resolve(PdfArchiver::class)->verify($archive))->toBeTrue();
});

it('keeps each school\'s archive apart when both archive the same document', function (): void {
    school('a');
    $inA = resolve(PdfArchiver::class)->archive(SampleDocument::make(type: 'proof'));

    school('b');
    $inB = resolve(PdfArchiver::class)->archive(SampleDocument::make(type: 'proof'));

    expect(PdfArchive::query()->pluck('path')->all())->toBe([$inB->path]);

    school('a');

    expect(PdfArchive::query()->pluck('path')->all())->toBe([$inA->path])
        ->and(Storage::disk('school')->exists($inB->path))->toBeFalse();
});
