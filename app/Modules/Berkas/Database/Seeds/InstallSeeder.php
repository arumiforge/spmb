<?php

declare(strict_types=1);

namespace Modules\Berkas\Database\Seeds;

use CodeIgniter\Database\Seeder;
use Modules\Berkas\Models\DocumentTypeModel;

/**
 * Default document types, used until the school confirms its list
 * (docs/phase-2-plan.md, open questions). Idempotent: a type whose code
 * already exists (even if deleted or changed by an admin) is left alone.
 */
class InstallSeeder extends Seeder
{
    /**
     * @var list<array<string, mixed>>
     */
    public const DEFAULTS = [
        ['code' => 'kk', 'kind' => 'paper', 'in_form' => 0, 'due_self' => 'reregistration', 'due_assisted' => 'registration', 'show_on_card' => 0, 'name' => 'Kartu Keluarga', 'description' => 'Kartu Keluarga asli atau fotokopinya, diserahkan ke sekolah. Semua tulisan harus terbaca jelas.', 'is_required' => 1, 'may_follow' => 0, 'max_size_kb' => 2048, 'extensions' => 'jpg,jpeg,png,pdf'],
        ['code' => 'akta', 'kind' => 'paper', 'in_form' => 0, 'due_self' => 'reregistration', 'due_assisted' => 'registration', 'show_on_card' => 0, 'name' => 'Akta Kelahiran', 'description' => 'Akta Kelahiran calon murid, asli atau fotokopinya, diserahkan ke sekolah.', 'is_required' => 1, 'may_follow' => 0, 'max_size_kb' => 2048, 'extensions' => 'jpg,jpeg,png,pdf'],
        ['code' => 'foto', 'kind' => 'upload', 'in_form' => 1, 'due_self' => 'registration', 'due_assisted' => 'registration', 'show_on_card' => 1, 'name' => 'Pas Foto', 'description' => 'Foto wajah terbaru, tampak depan, latar polos.', 'is_required' => 1, 'may_follow' => 0, 'max_size_kb' => 2048, 'extensions' => 'jpg,jpeg,png'],
        // Also added to installations seeded earlier by migration AddSkAktifDocumentType (keep name and text in
        // step); kind, size and due fields (D-118) are set there by AddKindToDocumentTypes.
        ['code' => 'sk-aktif', 'kind' => 'upload', 'in_form' => 1, 'due_self' => 'registration', 'due_assisted' => 'registration', 'show_on_card' => 0, 'name' => 'Surat Keterangan Aktif dari SD/MI', 'description' => 'Surat dari kepala SD/MI yang menyatakan calon murid masih terdaftar sebagai murid di sekolah itu. Harus ada cap sekolah dan tanda tangan kepala sekolah.', 'is_required' => 1, 'may_follow' => 0, 'max_size_kb' => 5120, 'extensions' => 'jpg,jpeg,png,pdf'],
        ['code' => 'rapor-skl', 'kind' => 'paper', 'in_form' => 0, 'due_self' => 'reregistration', 'due_assisted' => 'registration', 'show_on_card' => 0, 'name' => 'Rapor / Surat Keterangan Lulus', 'description' => 'Rapor kelas 6 semester terakhir atau Surat Keterangan Lulus, diserahkan ke sekolah.', 'is_required' => 1, 'may_follow' => 1, 'max_size_kb' => 5120, 'extensions' => 'jpg,jpeg,png,pdf'],
    ];

    public function run(): void
    {
        $model = model(DocumentTypeModel::class, false);
        $order = 0;

        foreach (self::DEFAULTS as $type) {
            $order += 10;

            if ($model->withDeleted()->where('code', $type['code'])->countAllResults() > 0) {
                continue;
            }

            $model->insert($type + ['sort_order' => $order, 'is_active' => 1]);
        }
    }
}
