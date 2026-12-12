<?php

declare(strict_types=1);

namespace Modules\Pendaftaran\Services;

use CodeIgniter\Database\BaseBuilder;
use Modules\Pendaftaran\Models\GuardianModel;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * The "Unduh Excel" file of the registration list: every registration the list query matches (no paging),
 * one row each, with Indonesian labels for codes.
 *
 * Personal data rules: never income, occupation or interview answers (D-126), never the private-link hash.
 * Every cell is written as text, so Excel keeps leading zeros and all 16 digits of NIK, NISN and phones.
 */
final class RegistrationExport
{
    /**
     * Column key → value of a joined row. Order is the column order of the sheet.
     */
    public const COLUMNS = [
        'number', 'name', 'gender', 'birthPlace', 'birthDate', 'nik', 'nisn', 'class', 'wave', 'method', 'channel',
        'status', 'documents', 'test', 'originSchool', 'contactPhone', 'phoneOwner', 'altPhone', 'studentPhone',
        'email', 'address', 'father', 'mother', 'guardian', 'registeredAt',
    ];

    /**
     * @param bool $withDocuments include the document status (Berkas module on)
     * @param bool $withTest      include the test status (Tes module on)
     */
    public function __construct(
        private readonly bool $withDocuments = true,
        private readonly bool $withTest = true,
    ) {
    }

    /**
     * Column keys of this export.
     *
     * @return list<string>
     */
    public function columns(): array
    {
        return array_values(array_filter(
            self::COLUMNS,
            fn (string $key): bool => ($key !== 'documents' || $this->withDocuments) && ($key !== 'test' || $this->withTest),
        ));
    }

    /**
     * Rows for the sheet, keyed by column, from a RegistrationModel::listing() query that already carries the
     * filters and the sort.
     *
     * @return list<array<string, string>>
     */
    public function rows(BaseBuilder $query): array
    {
        $rows      = $query->get()->getResultArray();
        $studentId = array_values(array_unique(array_map(static fn (array $r): int => (int) $r['student_id'], $rows)));
        $guardians = [];

        if ($studentId !== []) {
            foreach (model(GuardianModel::class, false)->whereIn('student_id', $studentId)->findAll() as $g) {
                $guardians[(int) $g['student_id']][(string) $g['relation']] = (string) $g['name'];
            }
        }

        $out = [];

        foreach ($rows as $row) {
            $kin   = $guardians[(int) $row['student_id']] ?? [];
            $out[] = [
                'number'       => (string) $row['registration_number'],
                'name'         => (string) $row['full_name'],
                'gender'       => self::label('Status.gender.', $row['gender']),
                'birthPlace'   => (string) $row['birth_place'],
                'birthDate'    => empty($row['birth_date']) ? '' : tanggal_indo((string) $row['birth_date']),
                'nik'          => (string) $row['nik'],
                'nisn'         => (string) $row['nisn'],
                'class'        => (string) $row['class_name'],
                'wave'         => (string) $row['wave_name'],
                'method'       => self::label('Status.method.', $row['method']),
                'channel'      => self::label('Status.channel.', $row['channel']),
                'status'       => self::label('Status.applicant.', $row['status']),
                'documents'    => self::label('Status.documents.', $row['document_status']),
                'test'         => self::label('Status.test.', $row['test_status']),
                'originSchool' => (string) $row['origin_school_name'],
                'contactPhone' => (string) $row['contact_phone'],
                'phoneOwner'   => self::label('Pendaftar.owners.', $row['contact_phone_owner']),
                'altPhone'     => (string) $row['alt_phone'],
                'studentPhone' => (string) $row['phone'],
                'email'        => (string) $row['contact_email'],
                'address'      => self::address($row),
                'father'       => $kin['father'] ?? '',
                'mother'       => $kin['mother'] ?? '',
                'guardian'     => $kin['guardian'] ?? '',
                'registeredAt' => empty($row['registered_at']) ? '' : tanggal_indo((string) $row['registered_at'], true),
            ];
        }

        return $out;
    }

    /**
     * @param list<array<string, string>> $rows from rows()
     */
    public function spreadsheet(array $rows): Spreadsheet
    {
        $book  = new Spreadsheet();
        $sheet = $book->getActiveSheet();
        $sheet->setTitle(mb_substr(lang('Pendaftar.export.sheet'), 0, 31));
        $columns = $this->columns();

        foreach ($columns as $i => $key) {
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($i + 1) . '1', lang('Pendaftar.export.columns.' . $key));
        }

        foreach ($rows as $r => $row) {
            foreach ($columns as $i => $key) {
                // Every cell is text: digits keep their leading zeros and text that starts with "=" is
                // never read as a formula.
                $sheet->setCellValueExplicit(Coordinate::stringFromColumnIndex($i + 1) . ($r + 2), $row[$key] ?? '', DataType::TYPE_STRING);
            }
        }

        $last = Coordinate::stringFromColumnIndex(count($columns));
        $sheet->getStyle('A1:' . $last . '1')->getFont()->setBold(true);
        $sheet->freezePane('A2');
        $sheet->setAutoFilter('A1:' . $last . max(1, count($rows) + 1));

        foreach (range(1, count($columns)) as $i) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($i))->setAutoSize(true);
        }

        return $book;
    }

    /**
     * The workbook as XLSX bytes.
     */
    public static function xlsx(Spreadsheet $book): string
    {
        $stream = fopen('php://memory', 'w+b');
        (new Xlsx($book))->save($stream);
        rewind($stream);
        $bytes = (string) stream_get_contents($stream);
        fclose($stream);
        $book->disconnectWorksheets();

        return $bytes;
    }

    private static function label(string $prefix, mixed $code): string
    {
        $code = (string) $code;

        if ($code === '') {
            return '';
        }

        $text = lang($prefix . $code);

        return $text === $prefix . $code ? $code : $text;
    }

    /**
     * One line: street, RT/RW, village, district, regency, province, postal code.
     *
     * @param array<string, mixed> $row
     */
    public static function address(array $row): string
    {
        $rtRw = trim((string) $row['rt']) === '' && trim((string) $row['rw']) === ''
            ? ''
            : 'RT ' . trim((string) $row['rt']) . '/RW ' . trim((string) $row['rw']);
        $parts = [
            $row['address'], $rtRw, $row['village'], $row['district'], $row['regency'], $row['province'], $row['postal_code'],
        ];

        return implode(', ', array_values(array_filter(array_map(static fn ($p): string => trim((string) $p), $parts), static fn (string $p): bool => $p !== '')));
    }
}
