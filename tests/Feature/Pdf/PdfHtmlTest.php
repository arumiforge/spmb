<?php

declare(strict_types=1);

use App\Pdf\PdfHtml;
use App\Pdf\Samples\SampleDocument;

it('renders the sample document with the shared CSS and page set-up', function (): void {
    $html = resolve(PdfHtml::class)->render(SampleDocument::make('Sekolah Uji'));

    expect($html)
        ->toContain('Sekolah Uji')
        ->toContain('REG-2027-0042')
        ->toContain('@page { size: 210mm 297mm; margin: 15mm 15mm 15mm 15mm; }')
        ->toContain('font-family: "DejaVu Sans"')
        ->not->toContain('display: flex');
});

it('lists the four embedded font files', function (): void {
    foreach (PdfHtml::fonts() as $path) {
        expect(is_file($path))->toBeTrue();
    }
});
