<?php

declare(strict_types=1);

use CodeIgniter\Test\CIUnitTestCase;
use Modules\Pendaftaran\Models\GuardianModel;
use Modules\Pendaftaran\Models\RegistrationModel;
use Modules\Pendaftaran\Services\RegistrationExport;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\Support\Database\FastDatabase;
use Tests\Support\Pendaftaran\RegistrationFixtures;

/**
 * The "Unduh Excel" file of the registration list: rows, labels, text cells, no economic data (D-126).
 *
 * @internal
 */
final class RegistrationExportTest extends CIUnitTestCase
{
    use FastDatabase;
    use RegistrationFixtures;

    protected $namespace;
    protected $refresh = true;

    public function testRowsCarryLabelsAndGuardianNames(): void
    {
        $reg = $this->makeRegistration([
            'full_name' => 'Ahmad Fauzi', 'gender' => 'L', 'nik' => '3319011705150001', 'nisn' => '0012345678',
            'address'   => 'Jl. Melati 5', 'rt' => '001', 'rw' => '002', 'village' => 'Jati', 'regency' => 'Kudus',
            'method'    => 'dibantu', 'channel' => 'admin', 'contact_phone_owner' => 'father', 'registered_at' => '2027-01-02 08:00:00',
        ]);
        $guardians = model(GuardianModel::class, false);
        $guardians->insert(['student_id' => $reg['student_id'], 'relation' => 'father', 'name' => 'Budi Santoso']);
        $guardians->insert(['student_id' => $reg['student_id'], 'relation' => 'guardian', 'name' => 'Kakek Sutrisno']);

        $rows = (new RegistrationExport())->rows(model(RegistrationModel::class, false)->listing());

        $this->assertCount(1, $rows);
        $row = $rows[0];
        $this->assertSame(RegistrationExport::COLUMNS, array_keys($row));
        $this->assertSame('Laki-laki', $row['gender']);
        $this->assertSame('17 Mei 2015', $row['birthDate']);
        $this->assertSame('Dibantu di sekolah', $row['method']);
        $this->assertSame('Formulir cadangan', $row['channel']);
        $this->assertSame('Ayah', $row['phoneOwner']);
        $this->assertSame('Jl. Melati 5, RT 001/RW 002, Jati, Kudus', $row['address']);
        $this->assertSame('Budi Santoso', $row['father']);
        $this->assertSame('', $row['mother']);
        $this->assertSame('Kakek Sutrisno', $row['guardian']);
        $this->assertSame('2 Januari 2027, 08.00 WIB', $row['registeredAt']);
    }

    public function testSheetWritesTextCellsAndLeavesOutSwitchedOffAreas(): void
    {
        $this->makeRegistration(['nik' => '3319011705150001', 'nisn' => '0012345678', 'full_name' => '=HYPERLINK("x")']);
        $export = new RegistrationExport(withDocuments: false, withTest: false);
        $rows   = $export->rows(model(RegistrationModel::class, false)->listing());

        $this->assertNotContains('documents', $export->columns());
        $this->assertNotContains('test', $export->columns());

        $file = tempnam(sys_get_temp_dir(), 'xlsx');
        file_put_contents($file, RegistrationExport::xlsx($export->spreadsheet($rows)));
        $sheet = IOFactory::load($file)->getActiveSheet();
        unlink($file);

        $data   = $sheet->toArray();
        $header = $data[0];
        $this->assertSame('Nomor pendaftaran', $header[0]);
        $this->assertNotContains('Status berkas', $header);
        $this->assertNotContains('Status tes', $header);

        foreach ($header as $column) {
            $this->assertDoesNotMatchRegularExpression('/penghasilan|pekerjaan|wawancara|tautan|token/i', (string) $column);
        }

        $row = array_combine($header, $data[1]);
        $this->assertSame('3319011705150001', $row['NIK']);
        $this->assertSame('0012345678', $row['NISN']);
        $this->assertSame('=HYPERLINK("x")', $row['Nama lengkap']);
        $nameCell = $sheet->getCell([array_search('Nama lengkap', $header, true) + 1, 2]);
        $this->assertSame('s', $nameCell->getDataType());
    }
}
