<?php

declare(strict_types=1);

use App\Modules\Kartu\Cards\CardAvailability;
use App\Modules\Kartu\Cards\CardTokenService;
use App\Modules\Kartu\Models\CardToken;
use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Platform\Audit\AuditEvent;
use App\Platform\Audit\Models\AuditLog;
use Tests\Support\Applicants;

/*
 * Card tokens and availability (D-247): one active token per registration until staff renew it; a renewed or
 * unknown token resolves to nothing; the token never reaches the audit log.
 */

beforeEach(function (): void {
    school('a');
});

it('reuses the active token until it is renewed', function (): void {
    $registration = Applicants::registration();
    $tokens = resolve(CardTokenService::class);

    $first = $tokens->tokenFor($registration);
    $again = $tokens->tokenFor($registration);

    expect($again->id)->toBe($first->id)
        ->and($first->token)->toMatch('/^[A-Za-z0-9_-]{43}$/')
        ->and(CardToken::query()->count())->toBe(1);

    $renewed = $tokens->renew($registration, null);

    expect($renewed->id)->not->toBe($first->id)
        ->and($first->refresh()->revoked_at)->not->toBeNull()
        ->and($tokens->tokenFor($registration)->id)->toBe($renewed->id)
        ->and(CardToken::query()->active()->count())->toBe(1);
});

it('resolves only the active token and notes when it was scanned', function (): void {
    $registration = Applicants::registration();
    $tokens = resolve(CardTokenService::class);
    $old = $tokens->tokenFor($registration);
    $new = $tokens->renew($registration);

    expect($tokens->resolve($old->token))->toBeNull()
        ->and($tokens->resolve('not a token!'))->toBeNull()
        ->and($tokens->resolve(str_repeat('a', 43)))->toBeNull();

    $found = $tokens->resolve($new->token);

    expect($found?->registration?->id)->toBe($registration->id)
        ->and($new->refresh()->last_seen_at)->not->toBeNull();

    $registration->delete();

    expect($tokens->resolve($new->token))->toBeNull();
});

it('logs issue and revoke on the registration without the token', function (): void {
    $registration = Applicants::registration();
    $tokens = resolve(CardTokenService::class);
    $card = $tokens->tokenFor($registration);
    $tokens->renew($registration, null);

    $logs = AuditLog::query()
        ->where('auditable_id', (string) $registration->id)
        ->whereIn('event', [AuditEvent::CardIssued->value, AuditEvent::CardRevoked->value])
        ->orderBy('id')
        ->get();

    expect($logs->map(fn (AuditLog $log): string => $log->event instanceof AuditEvent ? $log->event->value : (string) $log->event)->all())
        ->toBe(['card_issued', 'card_revoked', 'card_issued'])
        ->and(json_encode($logs->toArray(), JSON_THROW_ON_ERROR))->not->toContain($card->token);
});

it('lets the applicant have the card right away or after the check, never when cancelled', function (): void {
    $availability = resolve(CardAvailability::class);
    $registered = Applicants::registration();
    $verified = Applicants::registration([], ['status' => RegistrationStatus::Verified], $registered->wave, $registered->classType);
    $cancelled = Applicants::registration([], ['status' => RegistrationStatus::Cancelled], $registered->wave, $registered->classType);

    schoolSetting('a', 'card.available_when', CardAvailability::IMMEDIATELY);

    expect($availability->reasonFor($registered))->toBeNull()
        ->and($availability->reasonFor($cancelled))->toBe(CardAvailability::REASON_CANCELLED);

    schoolSetting('a', 'card.available_when', CardAvailability::AFTER_CHECK);

    expect($availability->reasonFor($registered))->toBe(CardAvailability::REASON_NOT_CHECKED)
        ->and($availability->forApplicant($verified))->toBeTrue()
        ->and($availability->forStaff($registered))->toBeTrue()
        ->and($availability->forStaff($cancelled))->toBeFalse();
});
