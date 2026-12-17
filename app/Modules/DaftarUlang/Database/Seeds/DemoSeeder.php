<?php

declare(strict_types=1);

namespace Modules\DaftarUlang\Database\Seeds;

use CodeIgniter\CLI\CLI;
use CodeIgniter\Database\Seeder;
use Modules\Berkas\Models\DocumentTypeModel;
use Modules\DaftarUlang\Libraries\Eligibility;
use Modules\DaftarUlang\Services\PaperOriginals;
use Modules\DaftarUlang\Services\ReregistrationService;
use Modules\Pendaftaran\Database\Seeds\DemoSeeder as PendaftaranDemo;
use Modules\Pendaftaran\Models\AcademicYearModel;

/**
 * Development data (php spark spmb:install --demo) for Daftar Ulang (overhaul stage 15). The accepted children of
 * the demo results stay eligible and untouched, except one (not the complete example applicant when another is
 * there) whose re-registration is started with one paper original received, so the desk's "Sedang diproses" list
 * and the workspace show work in progress. Then runs DemoInterviewSeeder (package a2) when it exists.
 * Idempotent: nothing is added while the year already has a re-registration.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->inProgress();

        $interview = DemoInterviewSeeder::class;

        if (class_exists($interview)) {
            $this->call($interview);
        }
    }

    private function inProgress(): void
    {
        $yearId = model(AcademicYearModel::class, false)->currentId();

        if ($yearId === 0 || $this->db->table('reregistrations rr')->join('registrations r', 'r.id = rr.registration_id')->where('r.academic_year_id', $yearId)->countAllResults() > 0) {
            return;
        }

        $builder = $this->db->table('registrations r')
            ->select('r.id, s.full_name')
            ->join('students s', 's.id = r.student_id')
            ->where('r.academic_year_id', $yearId);
        $rows = Eligibility::apply($builder, 'r')->orderBy('r.id', 'ASC')->get()->getResultArray();

        if ($rows === []) {
            return;
        }

        $others = array_values(array_filter($rows, static fn (array $row): bool => $row['full_name'] !== PendaftaranDemo::EXAMPLE_NAME));
        $chosen = $others[0] ?? $rows[0];
        $admin  = $this->db->table('users')->select('id')->where('username', 'admin')->get()->getRowArray();
        $by     = (int) ($admin['id'] ?? 0);
        $types  = model(DocumentTypeModel::class, false)->active();

        if ($by === 0) {
            return;
        }

        $id = (int) $chosen['id'];
        (new ReregistrationService())->start($id, $by);

        if ($types !== []) {
            $required = array_values(array_filter($types, static fn (array $type): bool => (int) $type['is_required'] === 1));
            (new PaperOriginals())->receive($id, (int) ($required[0] ?? $types[0])['id'], $by);
        }

        if (is_cli()) {
            CLI::write('  Daftar ulang: 1 sedang diproses (' . $chosen['full_name'] . ').');
        }
    }
}
