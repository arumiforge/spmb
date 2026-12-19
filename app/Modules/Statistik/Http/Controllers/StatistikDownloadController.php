<?php

declare(strict_types=1);

namespace App\Modules\Statistik\Http\Controllers;

use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Statistik\Enums\Breakdown;
use App\Modules\Statistik\Support\SmallCounts;
use App\Modules\Statistik\Support\StatistikReport;
use App\Modules\Statistik\Support\StatistikYear;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

/**
 * One Statistik breakdown as CSV (`/admin/statistik/unduh/{bagian}`, permission `laporan.export`, D-262): the same
 * year and rows as the page, a header row ("…", "Jumlah") and "< 3" for every group of one or two. The file is small
 * (one row per group), so it is built inside the request, where the school is still current.
 */
final readonly class StatistikDownloadController
{
    /** Byte order mark, so spreadsheet programs read the file as UTF-8. */
    private const string BOM = "\u{FEFF}";

    public function __construct(private StatistikReport $report) {}

    public function __invoke(Request $request, string $bagian): Response
    {
        $breakdown = Breakdown::from($bagian);
        $year = StatistikYear::fromRequest($request);
        abort_unless($year instanceof AcademicYear, 404);

        $rows = SmallCounts::rows($this->report->rows($breakdown, $year), $breakdown->sortsByCount());
        $lines = [[(string) __('Statistik.sections.'.$breakdown->textKey().'.header'), (string) __('Statistik.count')]];

        foreach ($rows as $row) {
            $lines[] = [$row['label'], (string) $row['value']];
        }

        $name = sprintf('statistik-%s-%s.csv', $breakdown->value, Str::slug(str_replace('/', '-', $year->code)));

        return response(self::BOM.$this->csv($lines), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$name.'"',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    /**
     * @param  list<list<string>>  $lines
     */
    private function csv(array $lines): string
    {
        $stream = fopen('php://temp', 'r+b');
        assert(is_resource($stream));

        foreach ($lines as $line) {
            fputcsv($stream, array_map($this->safe(...), $line), escape: '');
        }

        rewind($stream);
        $csv = (string) stream_get_contents($stream);
        fclose($stream);

        return $csv;
    }

    /** A value a spreadsheet would read as a formula gets a leading apostrophe (names typed by staff). */
    private function safe(string $value): string
    {
        return preg_match('/^(?:[=@\t\r]|[+\-](?!\d))/', $value) === 1 ? "'".$value : $value;
    }
}
