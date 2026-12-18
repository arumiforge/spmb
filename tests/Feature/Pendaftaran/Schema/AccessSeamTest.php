<?php

declare(strict_types=1);

use App\Modules\Pendaftaran\Access\ApplicantAccessToken;
use App\Modules\Pendaftaran\Contracts\RegistrationGate;
use App\Platform\Audit\Models\AuditLog;
use Tests\Support\Applicants;

beforeEach(function (): void {
    school('a');
});

it('issues a random access token and finds the registration by it', function (): void {
    $registration = Applicants::registration();
    $tokens = resolve(ApplicantAccessToken::class);

    $token = $tokens->issue($registration);

    expect($token)->toMatch('/^[A-Za-z0-9_-]{43}$/')
        ->and($token)->not->toContain($registration->registration_number)
        ->and($registration->fresh()?->getRawOriginal('access_token_hash'))->toBe(ApplicantAccessToken::hash($token))
        ->and($tokens->find($token)?->id)->toBe($registration->id)
        ->and($tokens->find('not-a-token'))->toBeNull()
        ->and($tokens->find(str_repeat('A', 43)))->toBeNull()
        ->and($registration->fresh()?->toArray())->not->toHaveKey('access_token_hash');
});

it('replaces the old token when a new one is issued', function (): void {
    $registration = Applicants::registration();
    $tokens = resolve(ApplicantAccessToken::class);

    $old = $tokens->issue($registration);
    $new = $tokens->issue($registration);

    expect($tokens->find($old))->toBeNull()
        ->and($tokens->find($new)?->id)->toBe($registration->id);
});

it('never writes the token or its hash into the audit log', function (): void {
    $registration = Applicants::registration();
    $token = resolve(ApplicantAccessToken::class)->issue($registration);

    $dump = (string) json_encode(AuditLog::query()->get(['old_values', 'new_values'])->toArray());

    expect($dump)->not->toContain($token)
        ->and($dump)->not->toContain(ApplicantAccessToken::hash($token));
});

it('allows registrations by default until the plan gate is bound', function (): void {
    $gate = resolve(RegistrationGate::class);

    expect($gate->allows())->toBeTrue()
        ->and($gate->reason())->toBeNull();
});
