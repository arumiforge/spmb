<?php

declare(strict_types=1);

namespace Modules\Pesan\Services;

use Modules\Pesan\Controllers\RiwayatPesan;
use Modules\Pesan\Libraries\Drivers\Drivers;

/**
 * The Pesan tab of the registration page (D-158): the child's WhatsApp messages, newest first, with "Kirim ulang"
 * on failed ones and a link to Kirim Pesan with this child picked. Null (no tab) while the Pesan module is off or
 * the user lacks pesan.kirim.
 */
final class RegistrationMessages
{
    public const LIMIT = 50;

    /**
     * @param array<string, mixed> $registration withStudent() row
     *
     * @return array{items: list<array<string, mixed>>, connected: bool, links: array{send: string|null, history: string}}|null
     */
    public static function forRegistration(array $registration): ?array
    {
        if (! service('modules')->isEnabled('Pesan') || auth()->user()?->can('pesan.kirim') !== true) {
            return null;
        }

        $id   = (int) $registration['id'];
        $rows = RiwayatPesan::messageQuery()
            ->where('n.registration_id', $id)
            ->orderBy('n.created_at', 'DESC')
            ->orderBy('n.id', 'DESC')
            ->limit(self::LIMIT)
            ->get()
            ->getResultArray();

        return [
            'items'     => array_map(RiwayatPesan::messageRow(...), $rows),
            'connected' => Drivers::connected(),
            'links'     => [
                'send'    => ($registration['status'] ?? '') === 'cancelled' ? null : url_to('kirim-pesan') . '?pilih=' . $id,
                'history' => url_to('riwayat-pesan'),
            ],
        ];
    }
}
