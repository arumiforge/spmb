<?php

declare(strict_types=1);

namespace Modules\Pesan\Database\Migrations;

use CodeIgniter\Database\Migration;
use CodeIgniter\I18n\Time;

/**
 * Three starting templates, all switched off (D-158): nothing is sent until the school checks the wording and
 * turns a template on. White label: the school name comes from {sekolah}; greeting without religious wording.
 */
class AddDefaultNotificationTemplates extends Migration
{
    public const TEMPLATES = [
        [
            'code'  => 'pendaftaran_diterima',
            'name'  => 'Pendaftaran diterima',
            'event' => 'registration_received',
            'body'  => "Halo Bapak/Ibu,\n\nPendaftaran {nama} di {sekolah} sudah kami terima.\nNomor pendaftaran: {nomor}\nKelas: {kelas}\n\nSimpan nomor ini. Cek status pendaftaran di {tautan_cek}\n\nTerima kasih.",
        ],
        [
            'code'  => 'hasil_terbit',
            'name'  => 'Hasil seleksi terbit',
            'event' => 'result_published',
            'body'  => "Halo Bapak/Ibu,\n\nHasil seleksi {nama} (nomor {nomor}) di {sekolah} sudah bisa dilihat.\n\nBuka {tautan_cek}, lalu masukkan nomor pendaftaran dan tanggal lahir anak.\n\nTerima kasih.",
        ],
        [
            'code'  => 'pesan_umum',
            'name'  => 'Pesan umum',
            'event' => null,
            'body'  => "Halo Bapak/Ibu,\n\nIni pesan dari panitia penerimaan murid baru {sekolah} untuk {nama} (nomor {nomor}).\n\n[Tulis isi pesan di sini]\n\nTerima kasih.",
        ],
    ];

    public function up(): void
    {
        $now     = Time::now()->toDateTimeString();
        $builder = $this->db->table('notification_templates');

        foreach (self::TEMPLATES as $template) {
            if ($builder->where('code', $template['code'])->countAllResults() > 0) {
                continue;
            }
            $builder->insert($template + ['channel' => 'whatsapp', 'is_active' => 0, 'created_at' => $now, 'updated_at' => $now]);
        }
    }

    public function down(): void
    {
        $this->db->table('notification_templates')
            ->whereIn('code', array_column(self::TEMPLATES, 'code'))
            ->delete();
    }
}
