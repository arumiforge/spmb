<?php

declare(strict_types=1);

use App\Central\Models\School;
use App\Modules\Pendaftaran\Drafts\DraftPruner;
use App\Modules\Pendaftaran\Models\RegistrationDraft;
use App\Modules\Pengaturan\Models\RegistrationWave;
use Illuminate\Console\Scheduling\Schedule;

require_once __DIR__.'/../Form/Support.php';

/**
 * `pendaftaran:drafts:prune` (D-241): drafts that expired longer ago than `registration.draft_retention_hours` are
 * deleted with their uploads; live and recently expired drafts stay.
 */
function pruneDraft(RegistrationWave $wave, string $expiresAt): RegistrationDraft
{
    return RegistrationDraft::query()->create([
        'token_hash' => RegistrationDraft::hashToken(bin2hex(random_bytes(8))),
        'academic_year_id' => $wave->academic_year_id,
        'wave_id' => $wave->id,
        'locale' => 'id',
        'data' => ['student' => ['full_name' => 'Siti']],
        'expires_at' => now()->modify($expiresAt),
    ]);
}

it('deletes drafts past the retention time only', function (string $preset): void {
    formSchool('a', $preset);
    $wave = formOpenWave();
    $live = pruneDraft($wave, '+10 minutes');
    $recent = pruneDraft($wave, '-23 hours');
    $old = pruneDraft($wave, '-25 hours');

    expect(resolve(DraftPruner::class)->prune())->toBe(1)
        ->and(RegistrationDraft::query()->pluck('id')->sort()->values()->all())->toBe([$live->id, $recent->id])
        ->and(RegistrationDraft::query()->find($old->id))->toBeNull();

    schoolSetting('a', 'registration.draft_retention_hours', 1);

    expect(resolve(DraftPruner::class)->prune())->toBe(1)
        ->and(RegistrationDraft::query()->pluck('id')->all())->toBe([$live->id]);
})->with(['umum', 'demo']);

it('prunes every school from the command and is scheduled hourly', function (): void {
    foreach (['a', 'b'] as $key) {
        formSchool($key, 'umum');
        $wave = formOpenWave();
        pruneDraft($wave, '-2 days');
        pruneDraft($wave, '+5 minutes');
    }

    School::forgetCurrent();

    $this->artisan('pendaftaran:drafts:prune')->expectsOutputToContain('2 expired draft(s) deleted.')->assertSuccessful();

    foreach (['a', 'b'] as $key) {
        expect(school($key)->execute(static fn (): int => RegistrationDraft::query()->count()))->toBe(1);
    }

    $event = collect(resolve(Schedule::class)->events())->first(static fn ($event): bool => $event->description === 'pendaftaran:drafts:prune');

    expect($event)->not->toBeNull()
        ->and($event->expression)->toBe('0 * * * *');
});
