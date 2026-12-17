<?php

declare(strict_types=1);

namespace Modules\Pesan\Database\Seeds;

use CodeIgniter\Database\Seeder;
use Modules\Pesan\Models\NotificationTemplateModel;

/**
 * Development data (php spark spmb:install --demo) for Pesan (overhaul stage 14): the "uji coba" driver when no
 * driver is chosen yet (nothing is really sent) and the three starting templates switched on. Idempotent, and
 * it never replaces a driver someone chose.
 */
class DemoSeeder extends Seeder
{
    /**
     * Codes of the starting templates (migration AddDefaultNotificationTemplates).
     */
    private const CODES = ['pendaftaran_diterima', 'hasil_terbit', 'pesan_umum'];

    public function run(): void
    {
        if ((string) setting('Pesan.driver') === '') {
            setting('Pesan.driver', 'fake');
        }

        if ((string) setting('Pesan.webhookSecret') === '') {
            setting('Pesan.webhookSecret', bin2hex(random_bytes(16)));
        }

        $templates = model(NotificationTemplateModel::class, false);

        foreach (self::CODES as $code) {
            $row = $templates->where('code', $code)->first();

            // One active template per automatic event: leave it off when the school switched on another one.
            if ($row === null || (int) $row['is_active'] === 1 || ($row['event'] !== null && $templates->activeFor((string) $row['event']) !== null)) {
                continue;
            }

            $templates->update((int) $row['id'], ['is_active' => 1]);
        }
    }
}
