<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Staff\Export;

use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pendaftaran\Staff\Listing\RegistrationFilters;
use App\Modules\Pendaftaran\Staff\Listing\RegistrationQuery;
use Closure;
use Illuminate\Support\Collection;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Cell\EmptyCell;
use OpenSpout\Common\Entity\Cell\NumericCell;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\CSV\Writer as CsvWriter;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;

/**
 * Writes Data Pendaftar as XLSX or CSV (D-252) with only the whitelisted columns (ExportColumns), the rows of the same
 * query as the list (RegistrationQuery), read in chunks so a large school does not fill the memory. Every value is
 * written as text, so a name that starts with `=` never becomes a formula; in CSV such a value gets a leading `'`.
 */
final class RegistrationExport
{
    private const int CHUNK = 500;

    public static function count(RegistrationFilters $filters): int
    {
        return RegistrationQuery::for($filters)->reorder()->count();
    }

    /**
     * Writes the file to `$path` (`php://output` to stream it) and returns the number of data rows.
     */
    public static function write(RegistrationFilters $filters, ExportFormat $format, string $path, string $zone): int
    {
        $writer = $format === ExportFormat::Csv ? new CsvWriter : new XlsxWriter;
        $columns = ExportColumns::all($zone);
        $rows = 0;

        $writer->openToFile($path);
        $writer->addRow(self::row(array_keys($columns), $format));

        RegistrationQuery::for($filters)
            ->with(ExportColumns::relations())
            ->chunk(self::CHUNK, static function (Collection $chunk) use ($writer, $columns, $format, &$rows): void {
                foreach ($chunk as $registration) {
                    /** @var Registration $registration */
                    $writer->addRow(self::row(
                        array_map(static fn (Closure $value): string|int|null => $value($registration), array_values($columns)),
                        $format,
                    ));
                    $rows++;
                }
            });

        $writer->close();

        return $rows;
    }

    /**
     * @param  list<string|int|null>  $values
     */
    private static function row(array $values, ExportFormat $format): Row
    {
        return new Row(array_map(static function (string|int|null $value) use ($format): Cell {
            if ($value === null) {
                return new EmptyCell(null, null);
            }

            if (is_int($value)) {
                return new NumericCell($value, null);
            }

            return new StringCell($format === ExportFormat::Csv ? self::safeCsv($value) : $value, null);
        }, $values));
    }

    /**
     * A CSV value that a spreadsheet would read as a formula gets a leading apostrophe. Phone numbers like
     * `+62812…` stay as they are.
     */
    private static function safeCsv(string $value): string
    {
        return preg_match('/^(?:[=@\t\r]|[+\-](?!\d))/', $value) === 1 ? "'".$value : $value;
    }
}
