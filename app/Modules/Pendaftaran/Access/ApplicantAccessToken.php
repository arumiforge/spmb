<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Access;

use App\Modules\Pendaftaran\Models\Registration;

/**
 * The applicant's private access link (D-008, D-241): a random URL-safe token shown once on the finish page. Only its
 * SHA-256 is stored (`registrations.access_token_hash`); issuing a new token replaces the old one, and the audit log
 * records the change as "diubah" without the value. R12 builds `/tautan/{token}`, Cek Status and the card on find().
 *
 * Stateless (Octane-safe); the registration is read on the current school's tenant connection.
 */
final class ApplicantAccessToken
{
    /** Random bytes of a token (43 URL-safe characters). */
    public const int BYTES = 32;

    /**
     * Issues a new token for the registration and returns it; the previous token stops working.
     */
    public function issue(Registration $registration): string
    {
        $token = rtrim(strtr(base64_encode(random_bytes(self::BYTES)), '+/', '-_'), '=');

        $registration->forceFill(['access_token_hash' => self::hash($token)])->save();

        return $token;
    }

    /**
     * The registration a token belongs to, or null (unknown, replaced or malformed token).
     */
    public function find(string $token): ?Registration
    {
        if (preg_match('/^[A-Za-z0-9_-]{40,128}$/', $token) !== 1) {
            return null;
        }

        return Registration::query()->where('access_token_hash', self::hash($token))->first();
    }

    public static function hash(string $token): string
    {
        return hash('sha256', $token);
    }
}
