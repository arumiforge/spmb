<?php

declare(strict_types=1);

namespace Modules\DaftarUlang\Services;

use CodeIgniter\Database\BaseBuilder;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * The "Unduh Excel" file of Data Daftar Ulang (overhaul stage 15, D-160): every child the list query matches
 * (no paging), one row each, with Indonesian labels for codes.
 *
 * Personal data rules (D-126): identity and statuses only. Never income, occupation, education, dependants or any
 * other interview answer (the interview status is allowed), never notes or exception reasons. Every cell is
 * written as text, so Excel keeps leading zeros and never reads a value as a formula.
 */
final class ReregistrationExport
{
    /**
     * Column keys in sheet order. Labels: lang('DaftarUlangData.export.columns.<key>').
     */
    public const COLUMNS = [
        'number', 'name', 'gender', 'birthPlace', 'birthDate', 'nisn', 'class', 'wave', 'contactPhone',
        'reregistration', 'administration', 'originals', 'interview', 'payment', 'equipment',
        'confirmedAt', 'confirmedBy', 'proofNumber',
    ];

    /**
     * Rows for the sheet, keyed by column, from a ReregistrationList::builder() query that already carries the
     * filters and the sort.
     *
     * @return list<array<string, string>>
     */
    public function rows(BaseBuilder $query): array
    {
        $rows      = $query->get()->getResultArray();
        $originals = self::originalsReceived(array_map(static fn (array $r): int => (int) $r['id'], $rows));
        $out       = [];

        foreach ($rows as $row) {
            $out[] = [
                'number'         => (string) $row['registration_number'],
                'name'           => (string) $row['full_name'],
                'gender'         => self::label('Status.gender.', $row['gender']),
                'birthPlace'     => (string) $row['birth_place'],
                'birthDate'      => empty($row['birth_date']) ? '' : tanggal_indo((string) $row['birth_date']),
                'nisn'           => (string) $row['nisn'],
                'class'          => (string) $row['class_name'],
                'wave'           => (string) $row['wave_name'],
                'contactPhone'   => (string) $row['contact_phone'],
                'reregistration' => self::label('Status.reregistration.', $row['reregistration_status']),
                'administration' => self::label('Status.administration.', $row['administration_status']),
                'originals'      => (string) ($originals[(int) $row['id']] ?? 0),
                'interview'      => self::label('Status.interview.', $row['interview_status']),
                'payment'        => self::label('Status.payment.', $row['payment_status']),
                'equipment'      => self::label('Status.equipment.', $row['equipment_status']),
                'confirmedAt'    => empty($row['confirmed_at']) ? '' : tanggal_indo((string) $row['confirmed_at'], true),
                'confirmedBy'    => (string) ($row['confirmed_by_name'] ?: $row['confirmed_by_username']),
                'proofNumber'    => (string) $row['proof_number'],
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
        $sheet->setTitle(mb_substr(lang('DaftarUlangData.export.sheet'), 0, 31));

        foreach (self::COLUMNS as $i => $key) {
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($i + 1) . '1', lang('DaftarUlangData.export.columns.' . $key));
        }

        foreach ($rows as $r => $row) {
            foreach (self::COLUMNS as $i => $key) {
                $sheet->setCellValueExplicit(Coordinate::stringFromColumnIndex($i + 1) . ($r + 2), $row[$key] ?? '', DataType::TYPE_STRING);
            }
        }

        $last = Coordinate::stringFromColumnIndex(count(self::COLUMNS));
        $sheet->getStyle('A1:' . $last . '1')->getFont()->setBold(true);
        $sheet->freezePane('A2');
        $sheet->setAutoFilter('A1:' . $last . max(1, count($rows) + 1));

        foreach (range(1, count(self::COLUMNS)) as $i) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($i))->setAutoSize(true);
        }

        return $book;
    }

    /**
     * Paper originals received per registration (a received row, returned or not).
     *
     * @param list<int> $registrationIds
     *
     * @return array<int, int>
     */
    private static function originalsReceived(array $registrationIds): array
    {
        if ($registrationIds === []) {
            return [];
        }

        $rows = db_connect()->table('reregistration_documents')
            ->select('registration_id, COUNT(*) AS received')
            ->whereIn('registration_id', $registrationIds)
            ->where('received_at IS NOT NULL', null, false)
            ->groupBy('registration_id')
            ->get()->getResultArray();

        return array_map('intval', array_column($rows, 'received', 'registration_id'));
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
}
