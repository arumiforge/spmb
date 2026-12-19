<?php

declare(strict_types=1);

namespace App\Modules\Kartu\Cards;

use App\Modules\Kartu\Models\CardToken;
use App\Modules\Pendaftaran\Models\Registration;
use App\Platform\Audit\AuditEvent;
use App\Platform\Audit\AuditLogger;
use App\Platform\Audit\Contracts\AuditActor;
use Illuminate\Support\Facades\DB;

/**
 * The card tokens (D-247): one active random token per registration, reused on every print until staff renew it.
 * Each write logs one event on the registration (`card_issued`, `card_revoked`, `card_printed`, D-035) with the card
 * row id only, never the token. Holds no state (Octane).
 */
final readonly class CardTokenService
{
    /** 32 random bytes, base64url without padding: 43 characters. */
    public const int BYTES = 32;

    /** What a token may look like; anything else is unknown without a query. */
    public const string PATTERN = '/^[A-Za-z0-9_-]{20,64}$/';

    public function __construct(private AuditLogger $audit) {}

    /**
     * The registration's active token, or a new one. Concurrent first prints are serialised on the registration row,
     * so a registration never gets two active tokens.
     */
    public function tokenFor(Registration $registration, ?int $staffId = null): CardToken
    {
        return DB::connection('tenant')->transaction(function () use ($registration, $staffId): CardToken {
            Registration::query()->whereKey($registration->id)->lockForUpdate()->first();

            $active = CardToken::query()->active()->where('registration_id', $registration->id)->latest('id')->first();

            return $active ?? $this->issue($registration, $staffId);
        });
    }

    /**
     * Revokes the active token (its QR code stops working) and issues a new one (a lost or misused card).
     */
    public function renew(Registration $registration, ?int $staffId = null): CardToken
    {
        return DB::connection('tenant')->transaction(function () use ($registration, $staffId): CardToken {
            Registration::query()->whereKey($registration->id)->lockForUpdate()->first();

            $active = CardToken::query()->active()->where('registration_id', $registration->id)->get();

            foreach ($active as $token) {
                $token->forceFill(['revoked_at' => now()])->save();
                $this->log(AuditEvent::CardRevoked, $registration, $token);
            }

            return $this->issue($registration, $staffId);
        });
    }

    /**
     * The active token with its registration, or null when the token is unknown, revoked or its registration is
     * deleted. Notes the scan time (not audited).
     */
    public function resolve(string $token): ?CardToken
    {
        if (preg_match(self::PATTERN, $token) !== 1) {
            return null;
        }

        $card = CardToken::query()->active()->where('token', $token)->with('registration')->first();

        if (! $card instanceof CardToken || ! $card->registration instanceof Registration) {
            return null;
        }

        $this->touch($card);

        return $card;
    }

    /** Notes when the card was last scanned (a technical time, not audited). */
    public function touch(CardToken $card): void
    {
        $card->forceFill(['last_seen_at' => now()])->saveQuietly();
    }

    /** Logs a print or download of the card on the registration. */
    public function printed(Registration $registration, CardToken $card): void
    {
        $this->log(AuditEvent::CardPrinted, $registration, $card);
    }

    public static function generate(): string
    {
        return rtrim(strtr(base64_encode(random_bytes(self::BYTES)), '+/', '-_'), '=');
    }

    private function issue(Registration $registration, ?int $staffId): CardToken
    {
        $card = CardToken::query()->create([
            'registration_id' => $registration->id,
            'token' => self::generate(),
            'created_by' => $staffId,
        ]);

        // A token made by the applicant's own download is logged as a guest change (no staff account behind it).
        $this->log(AuditEvent::CardIssued, $registration, $card, $staffId === null ? AuditActor::guest() : null);

        return $card;
    }

    private function log(AuditEvent $event, Registration $registration, CardToken $card, ?AuditActor $actor = null): void
    {
        $this->audit->school($event, $registration->getMorphClass(), $registration->id, null, ['card_id' => $card->id], $actor);
    }
}
