<?php

declare(strict_types=1);

use App\Central\Models\PlatformUser;
use App\Platform\Audit\Contracts\AuditActorType;
use App\Platform\Audit\Models\CentralAuditLog;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;

it('creates a platform admin with a temporary password shown once', function (): void {
    $status = Artisan::call('spmb:platform:admin', ['email' => 'Admin@Example.com', 'name' => 'Admin Platform', '--username' => 'admin.platform']);
    $output = Artisan::output();

    expect($status)->toBe(0);

    $admin = PlatformUser::query()->where('email', 'admin@example.com')->sole();
    preg_match('/Temporary password \(shown once\): (\S+)/', $output, $matches);

    expect($admin->username)->toBe('admin.platform')
        ->and($admin->password_change_required)->toBeTrue()
        ->and($matches[1] ?? null)->toBeString()
        ->and(Hash::check($matches[1] ?? '', $admin->password))->toBeTrue();

    $log = CentralAuditLog::query()->where('auditable_id', (string) $admin->id)->sole();

    expect($log->actor_type)->toBe(AuditActorType::Console)
        ->and(json_encode($log->new_values))->not->toContain($matches[1] ?? '');
});

it('refuses a taken email, a bad email or a bad username', function (array $arguments): void {
    PlatformUser::factory()->create(['email' => 'ada@example.com']);

    $this->artisan('spmb:platform:admin', $arguments)->assertFailed();

    expect(PlatformUser::query()->count())->toBe(1);
})->with([
    'taken email' => [['email' => 'ada@example.com', 'name' => 'Ada']],
    'bad email' => [['email' => 'bukan-email', 'name' => 'Ada']],
    'bad username' => [['email' => 'baru@example.com', 'name' => 'Ada', '--username' => 'Ada Lovelace']],
]);
