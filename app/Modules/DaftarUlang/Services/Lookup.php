<?php

declare(strict_types=1);

namespace Modules\DaftarUlang\Services;

use Modules\DaftarUlang\Libraries\Eligibility;
use Modules\Kartu\Services\CardTokenService;
use Modules\Pendaftaran\Models\RegistrationModel;
use Modules\Pengumuman\Models\AdmissionResultModel;
use Modules\Pengumuman\Models\AnnouncementModel;

/**
 * Finds the registration for the re-registration desk (D-127, D-160) from what staff type or scan: a card QR
 * (the card address …/kartu/<token>), a bare card code, or a registration number (trimmed, exact, any letter
 * case). The card token is resolved by Kartu's CardTokenService, as Tes attendance does; the QR never holds
 * NIK or NISN. Whether the child may re-register is Libraries\Eligibility; reason() only explains a refusal.
 */
final class Lookup
{
    /**
     * Longest input read (a card address with a long domain fits).
     */
    public const INPUT_MAX = 300;

    /**
     * The registration behind $input (RegistrationModel::withStudent row) and, when it cannot re-register or
     * nothing matches, a friendly sentence for staff.
     *
     * @return array{registration: array<string, mixed>|null, error: string|null}
     */
    public function find(string $input): array
    {
        $input = trim($input);

        if ($input === '') {
            return ['registration' => null, 'error' => lang('DaftarUlang.lookup.required')];
        }

        if (mb_strlen($input) > self::INPUT_MAX) {
            return ['registration' => null, 'error' => lang('DaftarUlang.lookup.notFound')];
        }

        $isUrl = preg_match('#/kartu/([A-Za-z0-9_-]+)/?(?:[?\#].*)?$#', $input, $m) === 1;
        $code  = $isUrl ? $m[1] : $input;
        $row   = null;

        if (preg_match('/\A[A-Za-z0-9_-]{20,64}\z/', $code) === 1) {
            $cards = new CardTokenService();

            if ($cards->isRevoked($code)) {
                return ['registration' => null, 'error' => lang('DaftarUlang.lookup.revoked')];
            }

            $row = $cards->resolve($code);
        }

        if ($row === null && ! $isUrl && mb_strlen($input) <= 30) {
            // The column collation is case-insensitive: "pmb-2027-0001" finds PMB-2027-0001.
            $row = model(RegistrationModel::class, false)->findByNumber($input);
        }

        if ($row === null) {
            return ['registration' => null, 'error' => lang('DaftarUlang.lookup.notFound')];
        }

        $reason = self::reason($row);

        return [
            'registration' => $row,
            'error'        => $reason === null ? null : lang('DaftarUlang.lookup.notEligible', [(string) $row['full_name'], (string) $row['registration_number'], $reason]),
        ];
    }

    /**
     * Why this registration cannot re-register now, or null when it can (Eligibility::allows).
     *
     * @param array<string, mixed> $registration registrations row (id, status, deleted_at)
     */
    public static function reason(array $registration): ?string
    {
        if (Eligibility::allows($registration)) {
            return null;
        }

        if (! empty($registration['deleted_at'])) {
            return lang('DaftarUlang.reason.deleted');
        }

        if (($registration['status'] ?? '') === 'cancelled') {
            return lang('DaftarUlang.reason.cancelled');
        }

        $results = model(AdmissionResultModel::class, false);
        $visible = $results->visibleForRegistration((int) $registration['id']);

        if ($visible !== null) {
            return lang('DaftarUlang.reason.outcome', [AdmissionResultModel::outcomeLabel((string) $visible['outcome'])]);
        }

        $result = $results->forRegistration((int) $registration['id']);

        if ($result !== null && $result['announcement_id'] !== null && $result['status'] !== AdmissionResultModel::DRAFT) {
            $announcement = model(AnnouncementModel::class, false)->find((int) $result['announcement_id']);

            if (is_array($announcement) && $announcement['status'] !== AnnouncementModel::DRAFT && ! empty($announcement['publish_at'])
                && ($announcement['kind'] ?? '') === AnnouncementModel::RESULT) {
                helper('ui');

                return lang('DaftarUlang.reason.scheduled', [tanggal_indo((string) $announcement['publish_at'], true)]);
            }
        }

        return lang('DaftarUlang.reason.noResult');
    }
}
