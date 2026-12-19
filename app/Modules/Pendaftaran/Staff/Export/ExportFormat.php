<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Staff\Export;

/**
 * File formats of the Data Pendaftar export (D-252): Excel by default, CSV with `format=csv`.
 */
enum ExportFormat: string
{
    case Xlsx = 'xlsx';
    case Csv = 'csv';

    public function contentType(): string
    {
        return match ($this) {
            self::Xlsx => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            self::Csv => 'text/csv; charset=UTF-8',
        };
    }
}
