<?php

declare(strict_types=1);

namespace Modules\Berkas\Database\Seeds;

use CodeIgniter\Database\Seeder;
use Modules\Berkas\Models\DocumentTypeModel;
use Modules\Berkas\Models\StudentDocumentModel;
use Modules\Berkas\Services\DocumentService;
use Modules\Berkas\Services\UploadRejected;
use Modules\Pendaftaran\Models\RegistrationModel;

/**
 * Demo documents (development only): for registrations that have no documents
 * yet, uploads generated sample images for the upload types and records some
 * paper documents as received, with a mix of statuses (D-118). Idempotent;
 * does nothing when there are no registrations (run "php spark spmb:install
 * --demo" again after the Pendaftaran demo data exists).
 */
class DemoSeeder extends Seeder
{
    private const LIMIT = 12;

    private ?int $staffId = null;

    public function run(): void
    {
        if (! extension_loaded('gd')) {
            return;
        }

        $types         = model(DocumentTypeModel::class, false)->active();
        $documents     = model(StudentDocumentModel::class, false);
        $registrations = model(RegistrationModel::class, false)->listing()->orderBy('r.id', 'ASC')->get(self::LIMIT)->getResultArray();
        $service       = new DocumentService();
        $staff         = $this->firstStaffId();

        if ($types === []) {
            return;
        }

        foreach ($registrations as $n => $registration) {
            if ($documents->where('registration_id', $registration['id'])->countAllResults() > 0) {
                continue;
            }

            foreach ($types as $t => $type) {
                // Leave some documents missing.
                if (($n + $t) % 5 === 4) {
                    continue;
                }

                try {
                    if (DocumentTypeModel::isPaper($type)) {
                        if ($staff !== null && $n % 2 === 0) {
                            $service->receivePaper($registration, $type, $staff);
                        }

                        continue;
                    }

                    $tmp = $this->sampleImage((string) $type['name'], (string) $registration['full_name']);
                    $doc = $service->upload($registration, $type, $tmp, 'demo-' . $type['code'] . '.jpg', $staff);
                    @unlink($tmp);

                    if ($staff !== null && $n % 3 === 1) {
                        $service->verify($doc, 'diterima', '', $staff);
                    } elseif ($staff !== null && $n % 3 === 2 && $t === 0) {
                        $service->verify($doc, 'perlu_diperbaiki', 'Foto buram, tulisan tidak terbaca. Mohon foto ulang di tempat terang.', $staff);
                    }
                } catch (UploadRejected) {
                    continue;
                }
            }
        }
    }

    private function sampleImage(string $title, string $name): string
    {
        $img = imagecreatetruecolor(900, 600);
        imagefill($img, 0, 0, (int) imagecolorallocate($img, 245, 247, 250));
        $ink = (int) imagecolorallocate($img, 31, 41, 55);
        imagerectangle($img, 20, 20, 879, 579, $ink);
        imagestring($img, 5, 50, 60, 'CONTOH - ' . strtoupper($title), $ink);
        imagestring($img, 4, 50, 110, $name, $ink);
        imagestring($img, 3, 50, 540, 'Data demo SPMB, bukan dokumen asli.', $ink);
        $path = (string) tempnam(sys_get_temp_dir(), 'spmb');
        imagejpeg($img, $path, 85);

        return $path;
    }

    private function firstStaffId(): ?int
    {
        if ($this->staffId === null) {
            $row           = $this->db->table('users')->select('id')->orderBy('id', 'ASC')->get(1)->getRowArray();
            $this->staffId = $row === null ? null : (int) $row['id'];
        }

        return $this->staffId;
    }
}
