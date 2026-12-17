<?php

declare(strict_types=1);

namespace Modules\DaftarUlang\Services;

use App\Controllers\Branding;
use FPDF;
use Modules\DaftarUlang\Libraries\WorkspaceTabs;
use Modules\Pendaftaran\Models\RegistrationModel;
use Modules\Pendaftaran\Models\StudentModel;
use Throwable;

/**
 * PDF proof of re-registration (D-126, D-127): school identity from settings (white label), proof number and
 * confirmation time, the child (name, number, class accepted, wave, year, masked NISN), paper originals received
 * and returned, the area statuses (re-registration, administration, and every workspace tab's status, so payment
 * and equipment rows appear by themselves in stages 16–17), the officer who confirmed, notes, an exception reason,
 * and signature lines. Never any interview answer: no income, occupation, education or dependants (D-126); the
 * interview shows as its status label only.
 *
 * Reads reregistrations, reregistration_documents and document_types with the query builder (package a1 owns
 * their models). Same text handling as Modules\Kartu\Services\CardPdf (FPDF core fonts are Latin-1). A4 portrait,
 * black on white.
 */
final class ProofPdf
{
    private const LEFT  = 15.0;
    private const WIDTH = 180.0;

    private FPDF $pdf;

    /**
     * Everything printed on the proof, or null when re-registration is not confirmed ("sudah") yet.
     *
     * @return array{number: string, confirmedAt: string, year: string, child: array<string, string>, documents: list<array{name: string, received: string, returned: string}>, statuses: list<array{label: string, value: string}>, officer: string, notes: string, exception: string}|null
     */
    public static function data(int $registrationId): ?array
    {
        $registration = model(RegistrationModel::class, false)->withStudent($registrationId);

        if ($registration === null || $registration['reregistration_status'] !== 'sudah') {
            return null;
        }

        $db    = db_connect();
        $proof = $db->table('reregistrations')->where('registration_id', $registrationId)->get(1)->getRowArray();

        if ($proof === null || $proof['status'] !== 'sudah') {
            return null;
        }

        $placed = $db->table('admission_results ar')->select('c.name')
            ->join('class_types c', 'c.id = ar.class_type_id')
            ->where('ar.registration_id', $registrationId)
            ->get(1)->getRowArray();

        $documents = array_map(static fn (array $row): array => [
            'name'     => (string) $row['name'],
            'received' => empty($row['received_at']) ? lang('Wawancara.proof.notYet') : tanggal_indo((string) $row['received_at']),
            'returned' => empty($row['returned_at']) ? lang('Wawancara.proof.notYet') : tanggal_indo((string) $row['returned_at']),
        ], $db->table('reregistration_documents d')
            ->select('t.name, d.received_at, d.returned_at')
            ->join('document_types t', 't.id = d.document_type_id')
            ->where('d.registration_id', $registrationId)
            ->groupStart()->where('d.received_at IS NOT NULL')->orWhere('d.returned_at IS NOT NULL')->groupEnd()
            ->orderBy('t.sort_order', 'ASC')->orderBy('t.id', 'ASC')
            ->get()->getResultArray());

        $statuses = [
            ['label' => lang('Wawancara.proof.reregistration'), 'value' => self::statusLabel('reregistration', 'sudah')],
            ['label' => lang('Wawancara.proof.administration'), 'value' => self::statusLabel('administration', (string) $registration['administration_status'])],
        ];

        foreach (WorkspaceTabs::all() as $tab) {
            $status = $tab->status($registration);

            if ($status !== null) {
                $statuses[] = ['label' => $status['label'], 'value' => self::statusLabel($status['group'], $status['status'])];
            }
        }

        return [
            'number'      => (string) $proof['proof_number'],
            'confirmedAt' => empty($proof['confirmed_at']) ? '-' : tanggal_indo((string) $proof['confirmed_at'], true),
            'year'        => (string) $registration['academic_year'],
            'child'       => [
                'name'      => (string) $registration['full_name'],
                'regNumber' => (string) $registration['registration_number'],
                'nisn'      => StudentModel::maskNisn($registration['nisn'] ?? null),
                'className' => (string) ($placed['name'] ?? $registration['class_name'] ?? '-'),
                'wave'      => (string) ($registration['wave_name'] ?? '-'),
            ],
            'documents' => $documents,
            'statuses'  => $statuses,
            'officer'   => self::userName($proof['confirmed_by'] ?? null),
            'notes'     => trim((string) ($proof['notes'] ?? '')),
            'exception' => trim((string) ($proof['exception_reason'] ?? '')),
        ];
    }

    /**
     * File name with the proof number: bukti-daftar-ulang-<number>.pdf.
     */
    public static function fileName(string $number): string
    {
        $slug = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($number)), '-');

        return 'bukti-daftar-ulang' . ($slug === '' ? '' : '-' . $slug) . '.pdf';
    }

    /**
     * @param array<string, mixed> $data self::data()
     *
     * @return string PDF bytes
     */
    public function render(array $data): string
    {
        $footer = [
            'printed' => $this->latin(lang('Wawancara.proof.printed', [tanggal_indo(date('Y-m-d H:i:s'), true)]) . ' · ' . $data['number']),
            'page'    => $this->latin(lang('Wawancara.proof.page', ['{PAGE}', '{nb}'])),
        ];

        $this->pdf = new class ($footer) extends FPDF {
            /**
             * @param array{printed: string, page: string} $footer
             */
            public function __construct(private readonly array $footer)
            {
                parent::__construct('P', 'mm', 'A4');
            }

            public function Footer(): void
            {
                $this->SetY(-14);
                $this->SetFont('Helvetica', '', 8);
                $this->SetTextColor(80, 80, 80);
                $this->Cell(120, 5, $this->footer['printed'], 0, 0, 'L');
                $this->Cell(0, 5, str_replace('{PAGE}', (string) $this->PageNo(), $this->footer['page']), 0, 0, 'R');
                $this->SetTextColor(0, 0, 0);
            }
        };

        $pdf = $this->pdf;
        $pdf->AliasNbPages();
        $pdf->SetAutoPageBreak(true, 20);
        $pdf->SetMargins(self::LEFT, 15, self::LEFT);
        $pdf->SetTitle($this->latin(lang('Wawancara.proof.title', [$data['number']])));
        $pdf->SetAuthor($this->latin((string) setting('School.name')));
        $pdf->SetCreator('SPMB');
        $pdf->AddPage();
        $pdf->SetTextColor(0, 0, 0);
        $pdf->SetDrawColor(0, 0, 0);

        $this->header($data);
        $this->section(lang('Wawancara.proof.sectionChild'));
        $this->facts([
            lang('Wawancara.proof.name')      => $data['child']['name'],
            lang('Wawancara.proof.regNumber') => $data['child']['regNumber'],
            lang('Wawancara.proof.nisn')      => $data['child']['nisn'],
            lang('Wawancara.proof.className') => $data['child']['className'],
            lang('Wawancara.proof.wave')      => $data['child']['wave'],
        ]);

        $this->section(lang('Wawancara.proof.sectionDocs'));
        $this->documents($data['documents']);

        $this->section(lang('Wawancara.proof.sectionStatus'));
        $facts = [];

        foreach ($data['statuses'] as $status) {
            $facts[$status['label']] = $status['value'];
        }

        $facts[lang('Wawancara.proof.officer')] = $data['officer'];
        $this->facts($facts);

        if ($data['exception'] !== '') {
            $this->paragraph(lang('Wawancara.proof.exception'), $data['exception']);
        }

        if ($data['notes'] !== '') {
            $this->paragraph(lang('Wawancara.proof.notes'), $data['notes']);
        }

        $this->signatures();

        return $pdf->Output('S');
    }

    /**
     * @param array<string, mixed> $data
     */
    private function header(array $data): void
    {
        $pdf   = $this->pdf;
        $textX = self::LEFT;

        if ($this->logo(self::LEFT, 14, 20)) {
            $textX = self::LEFT + 25;
        }

        $width = self::LEFT + self::WIDTH - $textX;
        $pdf->SetFont('Helvetica', 'B', 14);
        $pdf->SetXY($textX, 15);
        $pdf->Cell($width, 7, $this->fit((string) setting('School.name'), $width), 0, 2, 'L');
        $pdf->SetFont('Helvetica', '', 9);

        foreach ([(string) setting('School.address'), implode(' · ', array_filter([(string) setting('School.phone'), (string) setting('School.email')]))] as $line) {
            if (trim($line) !== '') {
                $pdf->Cell($width, 4.5, $this->fit($line, $width), 0, 2, 'L');
            }
        }

        $y = max($pdf->GetY() + 2, 37);
        $pdf->SetLineWidth(0.5);
        $pdf->Line(self::LEFT, $y, self::LEFT + self::WIDTH, $y);

        $pdf->SetXY(self::LEFT, $y + 4);
        $pdf->SetFont('Helvetica', 'B', 13);
        $pdf->Cell(self::WIDTH, 7, $this->latin(lang('Wawancara.proof.heading')), 0, 2, 'C');
        $pdf->SetFont('Helvetica', '', 10);
        $pdf->Cell(self::WIDTH, 5, $this->latin(lang('Wawancara.proof.year', [$data['year']])), 0, 2, 'C');
        $pdf->Ln(3);

        $this->facts([
            lang('Wawancara.proof.number')      => $data['number'],
            lang('Wawancara.proof.confirmedAt') => $data['confirmedAt'],
        ], true);
    }

    private function section(string $title): void
    {
        $pdf = $this->pdf;
        $pdf->Ln(3);
        $pdf->SetX(self::LEFT);
        $pdf->SetFont('Helvetica', 'B', 11);
        $pdf->SetFillColor(235, 235, 235);
        $pdf->Cell(self::WIDTH, 7, $this->latin($title), 0, 1, 'L', true);
        $pdf->Ln(1);
    }

    /**
     * Label : value rows.
     *
     * @param array<string, string> $facts
     */
    private function facts(array $facts, bool $mono = false): void
    {
        $pdf = $this->pdf;

        foreach ($facts as $label => $value) {
            $pdf->SetX(self::LEFT);
            $pdf->SetFont('Helvetica', '', 10);
            $pdf->Cell(48, 6.5, $this->latin($label), 0, 0, 'L');
            $pdf->Cell(4, 6.5, ':', 0, 0, 'L');
            $pdf->SetFont($mono ? 'Courier' : 'Helvetica', 'B', 10.5);
            $pdf->Cell(self::WIDTH - 52, 6.5, $this->fit($value === '' ? '-' : $value, self::WIDTH - 52), 0, 1, 'L');
        }
    }

    /**
     * @param list<array{name: string, received: string, returned: string}> $documents
     */
    private function documents(array $documents): void
    {
        $pdf = $this->pdf;

        if ($documents === []) {
            $pdf->SetX(self::LEFT);
            $pdf->SetFont('Helvetica', 'I', 10);
            $pdf->Cell(self::WIDTH, 7, $this->latin(lang('Wawancara.proof.docNone')), 0, 1, 'L');

            return;
        }

        $cols = [100, 40, 40];
        $pdf->SetX(self::LEFT);
        $pdf->SetFont('Helvetica', 'B', 9.5);
        $pdf->SetLineWidth(0.2);

        foreach ([lang('Wawancara.proof.docName'), lang('Wawancara.proof.docReceived'), lang('Wawancara.proof.docReturned')] as $i => $label) {
            $pdf->Cell($cols[$i], 7, $this->latin($label), 1, 0, $i === 0 ? 'L' : 'C');
        }

        $pdf->Ln();
        $pdf->SetFont('Helvetica', '', 9.5);

        foreach ($documents as $row) {
            $pdf->SetX(self::LEFT);
            $pdf->Cell($cols[0], 7, $this->fit($row['name'], $cols[0] - 2), 1, 0, 'L');
            $pdf->SetFont('Helvetica', '', 9.5);
            $pdf->Cell($cols[1], 7, $this->latin($row['received']), 1, 0, 'C');
            $pdf->Cell($cols[2], 7, $this->latin($row['returned']), 1, 1, 'C');
        }
    }

    private function paragraph(string $label, string $text): void
    {
        $pdf = $this->pdf;
        $pdf->Ln(2);
        $pdf->SetX(self::LEFT);
        $pdf->SetFont('Helvetica', 'B', 10);
        $pdf->Cell(self::WIDTH, 6, $this->latin($label), 0, 1, 'L');
        $pdf->SetX(self::LEFT);
        $pdf->SetFont('Helvetica', '', 10);
        $pdf->MultiCell(self::WIDTH, 5.5, $this->latin($text, false), 0, 'L');
    }

    private function signatures(): void
    {
        $pdf = $this->pdf;

        if ($pdf->GetY() + 45 > 277) {
            $pdf->AddPage();
        }

        $pdf->Ln(8);
        $top = $pdf->GetY();
        $w   = 70.0;

        $pdf->SetFont('Helvetica', '', 10);
        $pdf->SetXY(self::LEFT + self::WIDTH - $w, $top);
        $pdf->Cell($w, 6, $this->latin(lang('Wawancara.proof.place', [tanggal_indo(date('Y-m-d'))])), 0, 2, 'C');

        foreach ([[self::LEFT, lang('Wawancara.proof.parentSign')], [self::LEFT + self::WIDTH - $w, lang('Wawancara.proof.officerSign')]] as [$x, $label]) {
            $pdf->SetXY($x, $top + 6);
            $pdf->Cell($w, 6, $this->latin($label), 0, 2, 'C');
            $pdf->SetXY($x, $top + 32);
            $pdf->Cell($w, 6, $this->latin(lang('Wawancara.proof.signLine')), 0, 2, 'C');
        }
    }

    /**
     * School logo re-encoded to a plain PNG (as on the card); skipped quietly when unreadable.
     */
    private function logo(float $x, float $y, float $size): bool
    {
        $name = basename((string) setting('School.logoPath'));
        $file = Branding::DIR . $name;

        if ($name === '' || ! is_file($file) || ! extension_loaded('gd')) {
            return false;
        }

        $tmp = WRITEPATH . 'cache/bukti-daftar-ulang-logo-' . bin2hex(random_bytes(6)) . '.png';

        try {
            $image = imagecreatefromstring((string) file_get_contents($file));

            if ($image === false) {
                return false;
            }

            imagesavealpha($image, true);
            imageinterlace($image, false);
            imagepng($image, $tmp);
            $scale = $size / max(imagesx($image), imagesy($image), 1);
            $w     = imagesx($image) * $scale;
            $h     = imagesy($image) * $scale;
            $this->pdf->Image($tmp, $x + ($size - $w) / 2, $y + ($size - $h) / 2, $w, $h, 'PNG');

            return true;
        } catch (Throwable $e) {
            log_message('warning', 'Re-registration proof logo skipped: ' . $e->getMessage());

            return false;
        } finally {
            if (is_file($tmp)) {
                unlink($tmp);
            }
        }
    }

    /**
     * Latin-1 text that fits $width at the current font: shortens with "..." when needed.
     */
    private function fit(string $text, float $width): string
    {
        $pdf  = $this->pdf;
        $text = $this->latin($text);

        if ($pdf->GetStringWidth($text) <= $width) {
            return $text;
        }

        while ($text !== '' && $pdf->GetStringWidth($text . '...') > $width) {
            $text = substr($text, 0, -1);
        }

        return rtrim($text) . '...';
    }

    /**
     * UTF-8 → windows-1252 for FPDF core fonts; unknown characters become "?". $flatten joins lines.
     */
    private function latin(string $text, bool $flatten = true): string
    {
        $text = $flatten ? trim(preg_replace('/\s+/u', ' ', $text) ?? '') : trim(str_replace("\r", '', $text));

        if ($text === '') {
            return '';
        }

        $converted = @iconv('UTF-8', 'windows-1252//TRANSLIT', $text);

        return $converted === false ? (string) mb_convert_encoding($text, 'ISO-8859-1', 'UTF-8') : $converted;
    }

    private static function statusLabel(string $group, string $status): string
    {
        $key   = "Status.{$group}.{$status}";
        $label = lang($key);

        return $label === $key ? ($status === '' ? '-' : $status) : $label;
    }

    private static function userName(mixed $id): string
    {
        if ($id === null || $id === '') {
            return '-';
        }

        $row = db_connect()->table('users')->select('username, full_name')->where('id', (int) $id)->get()->getRowArray();

        return $row === null ? '-' : (string) (($row['full_name'] ?? '') !== '' ? $row['full_name'] : $row['username']);
    }
}
