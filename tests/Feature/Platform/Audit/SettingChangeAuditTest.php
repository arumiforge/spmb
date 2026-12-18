<?php

declare(strict_types=1);

use App\Platform\Audit\AuditEvent;
use App\Platform\Audit\Contracts\AuditActor;
use App\Platform\Audit\Contracts\AuditActorType;
use App\Platform\Audit\Models\AuditLog;
use App\Platform\Audit\Models\CentralAuditLog;
use App\Platform\Settings\Contracts\SettingScope;
use App\Platform\Settings\Events\SettingChanged;
use App\Tenancy\Exceptions\NoCurrentSchool;

it('logs a school setting change in the current school', function (): void {
    $school = school('a');

    event(new SettingChanged(SettingScope::School, 'pendaftaran.kuota', 100, 120, AuditActor::user(4, 'Bu Sari'), $school->id));

    $log = AuditLog::query()->sole();
    expect($log->event)->toBe(AuditEvent::SettingChanged)
        ->and($log->auditable_type)->toBe('setting')
        ->and($log->auditable_id)->toBe('pendaftaran.kuota')
        ->and($log->old_values)->toBe(['pendaftaran.kuota' => 100])
        ->and($log->new_values)->toBe(['pendaftaran.kuota' => 120])
        ->and($log->actor_type)->toBe(AuditActorType::User)
        ->and($log->actor_id)->toBe('4')
        ->and(CentralAuditLog::query()->count())->toBe(0);
});

it('stores masked secret values as given', function (): void {
    school('a');

    event(new SettingChanged(SettingScope::School, 'wa.token', '****abcd', '****wxyz', AuditActor::system()));

    expect(AuditLog::query()->sole()->new_values)->toBe(['wa.token' => '****wxyz']);
});

it('logs the change in the school the event names, even when another school is current', function (): void {
    $a = school('a');
    school('b');

    event(new SettingChanged(SettingScope::School, 'situs.judul', null, 'Selamat datang', AuditActor::system(), $a->id));

    expect(AuditLog::query()->count())->toBe(0);

    school('a');
    expect(AuditLog::query()->sole()->auditable_id)->toBe('situs.judul');
});

it('logs platform and plan setting changes centrally', function (SettingScope $scope): void {
    event(new SettingChanged($scope, 'platform.nama', 'A', 'B', AuditActor::platformUser(1, 'Staf')));

    $log = CentralAuditLog::query()->sole();
    expect($log->event)->toBe(AuditEvent::SettingChanged)
        ->and($log->auditable_id)->toBe('platform.nama')
        ->and($log->school_id)->toBeNull()
        ->and($log->actor_type)->toBe(AuditActorType::PlatformUser)
        ->and($log->new_values)->toBe(['platform.nama' => 'B']);
})->with([SettingScope::Platform, SettingScope::Plan]);

it('refuses a school setting change without a school', function (): void {
    expect(fn () => event(new SettingChanged(SettingScope::School, 'x', 1, 2, AuditActor::system())))
        ->toThrow(NoCurrentSchool::class);
});
