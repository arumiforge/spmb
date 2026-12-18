<?php

declare(strict_types=1);

namespace Tests\Feature\Pdf\Support;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use PHPUnit\Framework\Assert;

/**
 * Test harness for PDF output (rewrite plan §9.1, D-197): extracts the text with pdftotext (poppler-utils) so tests
 * can check key fields on every engine. When PDF_TESTS_REQUIRE_ENGINES=1 (CI) a missing tool or engine fails the
 * test instead of skipping it.
 */
final class PdfText
{
    public static function of(string $pdf): string
    {
        Assert::assertStringStartsWith('%PDF-', $pdf, 'The output is not a PDF.');

        $file = tempnam(sys_get_temp_dir(), 'spmb-pdf-');
        file_put_contents($file, $pdf);

        try {
            $result = Process::run(['pdftotext', '-layout', '-enc', 'UTF-8', $file, '-']);
            Assert::assertTrue($result->successful(), 'pdftotext failed: '.$result->errorOutput());

            return $result->output();
        } finally {
            File::delete($file);
        }
    }

    /** Text with runs of whitespace collapsed to one space, for checks that ignore layout. */
    public static function flat(string $pdf): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', self::of($pdf)));
    }

    public static function pages(string $pdf): int
    {
        return preg_match_all('/\/Type\s*\/Page[^s]/', $pdf);
    }

    /** Skips (or in CI fails) when a precondition such as pdftotext, Gotenberg or Node is missing. */
    public static function requireOrSkip(bool $available, string $what): void
    {
        if ($available) {
            return;
        }

        if (filter_var(env('PDF_TESTS_REQUIRE_ENGINES', false), FILTER_VALIDATE_BOOL)) {
            Assert::fail($what.' is required here (PDF_TESTS_REQUIRE_ENGINES=1).');
        }

        test()->markTestSkipped($what.' is not available.');
    }

    public static function hasPdftotext(): bool
    {
        return Process::run(['pdftotext', '-v'])->successful();
    }

    /** The key fields of SampleDocument that every engine must show. */
    public static function assertSampleText(string $pdf, string $schoolName): void
    {
        $text = self::flat($pdf);

        foreach ([$schoolName, 'Data Pendaftar', 'REG-2027-0042', 'Aisyah Putri Ramadhani', 'Jadwal Tes', 'Tes tulis', '5 Januari 2027', 'Ruang 2', 'Bawa kartu ini saat tes.'] as $expected) {
            Assert::assertStringContainsString($expected, $text, 'Missing in PDF text: '.$expected);
        }
    }
}
