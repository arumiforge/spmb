<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Billing\Enums\ReminderReason;
use App\Central\Billing\Enums\SubscriptionStatus;
use App\Central\Billing\Events\SubscriptionStatusChanged;
use App\Central\Billing\Models\Subscription;
use App\Central\Billing\Models\SubscriptionReminder;
use App\Central\Billing\Notifications\SubscriptionReminderMail;
use App\Central\Billing\Notifications\WhatsApp\FakeWhatsApp;
use App\Central\Billing\Reminders\QueueStatusReminder;
use App\Central\Billing\Reminders\ReminderSender;
use App\Central\Billing\Reminders\SendSubscriptionReminder;
use App\Central\Billing\Subscriptions\SubscriptionChanges;
use App\Central\Models\School;
use App\Platform\Settings\Contracts\PlatformSettings;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseTransactionsManager;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\Support\StaffAccounts;

/**
 * Subscription reminders (D-234): before the end on each configured day only, at most one a day per subscription,
 * on status changes, by email to the school's Super Admins and the school's address and by WhatsApp through the
 * chosen driver (never a real Fonnte call).
 */
beforeEach(function (): void {
    Mail::fake();
    Http::preventStrayRequests();

    // The test's wrapping central transaction never commits: as in Laravel's DatabaseTransactions, after-commit
    // events (SubscriptionStatusChanged) then fire when the change's own transaction ends.
    $transactions = new DatabaseTransactionsManager(['central']);
    app()->instance('db.transactions', $transactions);
    DB::connection('central')->setTransactionManager($transactions);
    $this->settings = resolve(PlatformSettings::class);
    $this->settings->set('platform.subscription.reminder_days', [7, 1]);
    $this->settings->set('platform.whatsapp.driver', 'fake');

    $this->school = school('a', false);
    $this->school->execute(function (): void {
        $this->admin = StaffAccounts::make(SchoolRole::SuperAdmin, attributes: ['name' => 'Admin Satu', 'email' => 'admin-satu@contoh.test']);
        StaffAccounts::make(SchoolRole::SuperAdmin, attributes: ['email' => 'admin-lama@contoh.test', 'deactivated_at' => now()]);
        StaffAccounts::make(SchoolRole::Panitia, attributes: ['email' => 'panitia@contoh.test']);
    });
    schoolSetting('a', 'school.identity.whatsapp', '6281200000001');
    School::forgetCurrent();

    $this->endsOn = CarbonImmutable::parse('2027-03-10');
    $this->subscription = resolve(SubscriptionChanges::class)->start(
        $this->school, null, SubscriptionStatus::Trial, $this->endsOn->subDays(29), $this->endsOn, 'Masa coba',
    );

    $this->at = static function (string $day): void {
        Date::setTestNow(CarbonImmutable::parse($day.' 08:00', 'Asia/Jakarta'));
    };

});

afterEach(function (): void {
    Date::setTestNow();
    School::forgetCurrent();
});

it('reminds on each configured day before the end and on no other day', function (): void {
    foreach (CarbonImmutable::parse('2027-02-28')->daysUntil('2027-03-11') as $day) {
        ($this->at)($day->toDateString());
        $this->artisan('spmb:subscriptions:remind', ['--sync' => true])->assertSuccessful();
    }

    $reminders = SubscriptionReminder::query()->where('subscription_id', $this->subscription->id)->oldest('sent_on')->get();

    expect($reminders->map(static fn (SubscriptionReminder $reminder): string => $reminder->sent_on->toDateString())->all())
        ->toBe(['2027-03-03', '2027-03-09'])
        ->and($reminders->pluck('days_before')->all())->toBe([7, 1])
        ->and($reminders->pluck('reason')->unique()->all())->toBe([ReminderReason::BeforeEnd])
        ->and($reminders->first()?->status)->toBe(SubscriptionStatus::Trial)
        ->and($reminders->first()?->channels)->toBe(['mail' => 'sent', 'whatsapp' => 'sent']);

    Mail::assertSentCount(2);
    Mail::assertSent(SubscriptionReminderMail::class, fn (SubscriptionReminderMail $mail): bool => $mail->hasTo('admin-satu@contoh.test')
        && ! $mail->hasTo('admin-lama@contoh.test')
        && ! $mail->hasTo('panitia@contoh.test'));
});

it('queues one job per due subscription and none for a subscription that is not due', function (): void {
    Queue::fake();
    $other = school('b', false);
    resolve(SubscriptionChanges::class)->start($other, null, SubscriptionStatus::Active, $this->endsOn->subYear(), $this->endsOn->addDays(2));
    ($this->at)('2027-03-03');

    $this->artisan('spmb:subscriptions:remind')->expectsOutput('1 reminder(s) queued.')->assertSuccessful();

    Queue::assertPushed(SendSubscriptionReminder::class, 1);
    Queue::assertPushed(SendSubscriptionReminder::class, fn (SendSubscriptionReminder $job): bool => $job->subscriptionId === $this->subscription->id
        && $job->reason === ReminderReason::BeforeEnd
        && $job->daysBefore === 7
        && $job->queue === SendSubscriptionReminder::QUEUE);
});

it('sends at most one reminder a day, even when run twice or when the status changes that day', function (): void {
    ($this->at)('2027-03-09');
    $this->artisan('spmb:subscriptions:remind', ['--sync' => true])->assertSuccessful();
    $this->artisan('spmb:subscriptions:remind', ['--sync' => true])->assertSuccessful();
    resolve(SubscriptionChanges::class)->transition($this->subscription, SubscriptionStatus::Suspended, 'Uji', CarbonImmutable::parse('2027-03-09'));

    expect(SubscriptionReminder::query()->where('subscription_id', $this->subscription->id)->count())->toBe(1);
    Mail::assertSentCount(1);

    // The next day the status change is announced.
    ($this->at)('2027-03-10');
    expect(resolve(ReminderSender::class)->send($this->subscription->id, ReminderReason::StatusChanged, status: SubscriptionStatus::Suspended)?->status)
        ->toBe(SubscriptionStatus::Suspended);
    Mail::assertSentCount(2);
});

it('announces grace, read-only, suspended, archived and active again, and not a paid trial', function (): void {
    $changes = resolve(SubscriptionChanges::class);
    $subjects = [];

    foreach ([
        ['2027-03-11', SubscriptionStatus::Grace, 'sudah berakhir'],
        ['2027-03-25', SubscriptionStatus::ReadOnly, 'sekarang hanya bisa dilihat'],
        ['2027-04-24', SubscriptionStatus::Suspended, 'dihentikan sementara'],
        ['2027-10-21', SubscriptionStatus::Archived, 'sudah diarsipkan'],
        ['2027-10-22', SubscriptionStatus::Active, 'aktif kembali'],
    ] as [$day, $status, $words]) {
        ($this->at)($day);
        $status === SubscriptionStatus::Active
            ? $changes->extend($this->subscription, CarbonImmutable::parse('2028-10-21'), 'Pembayaran diterima', CarbonImmutable::parse($day))
            : $changes->transition($this->subscription, $status, 'Uji', CarbonImmutable::parse($day));
        $subjects[$status->value] = $words;
    }

    $reminders = SubscriptionReminder::query()->where('subscription_id', $this->subscription->id)->oldest('sent_on')->get();

    expect($reminders->pluck('status')->all())->toBe([
        SubscriptionStatus::Grace, SubscriptionStatus::ReadOnly, SubscriptionStatus::Suspended, SubscriptionStatus::Archived, SubscriptionStatus::Active,
    ])->and($reminders->pluck('reason')->unique()->all())->toBe([ReminderReason::StatusChanged]);

    foreach ($subjects as $words) {
        Mail::assertSent(SubscriptionReminderMail::class, static fn (SubscriptionReminderMail $mail): bool => str_contains($mail->reminder->subject, $words));
    }

    // Archived: the school's pages are gone, so no link to them.
    Mail::assertSent(SubscriptionReminderMail::class, static fn (SubscriptionReminderMail $mail): bool => str_contains($mail->reminder->subject, 'diarsipkan')
        && $mail->reminder->actionUrl === null);

    // A trial that is paid becomes active without a "back again" message.
    $school = school('b', false);
    $trial = $changes->start($school, null, SubscriptionStatus::Trial, CarbonImmutable::parse('2027-10-01'), CarbonImmutable::parse('2027-10-30'));
    Event::fake([SubscriptionStatusChanged::class]);
    $changes->transition($trial, SubscriptionStatus::Active, 'Pembayaran diterima', CarbonImmutable::parse('2027-10-22'));
    Event::assertDispatched(SubscriptionStatusChanged::class, 1);
    Event::dispatched(SubscriptionStatusChanged::class)->each(static fn (array $call) => resolve(QueueStatusReminder::class)->handle($call[0]));

    expect(SubscriptionReminder::query()->where('subscription_id', $trial->id)->exists())->toBeFalse();
});

it('skips a stale status job whose status has moved on', function (): void {
    ($this->at)('2027-03-25');
    $changes = resolve(SubscriptionChanges::class);
    Queue::fake();
    $changes->transition($this->subscription, SubscriptionStatus::Grace, 'Uji', CarbonImmutable::parse('2027-03-11'));
    $changes->transition($this->subscription, SubscriptionStatus::ReadOnly, 'Uji', CarbonImmutable::parse('2027-03-25'));

    $sender = resolve(ReminderSender::class);

    expect($sender->send($this->subscription->id, ReminderReason::StatusChanged, status: SubscriptionStatus::Grace))->toBeNull()
        ->and($sender->send($this->subscription->id, ReminderReason::StatusChanged, status: SubscriptionStatus::ReadOnly)?->status)
        ->toBe(SubscriptionStatus::ReadOnly);
    Queue::assertPushed(SendSubscriptionReminder::class, 2);
    Queue::assertPushed(SendSubscriptionReminder::class, fn (SendSubscriptionReminder $job): bool => $job->status === SubscriptionStatus::Grace
        && $job->reason === ReminderReason::StatusChanged
        && $job->daysBefore === null);
});

it('writes the email in plain Indonesian with the end date and the link to the Langganan page', function (): void {
    schoolSetting('a', 'school.identity.email', 'tu@contoh.test');
    School::forgetCurrent();
    ($this->at)('2027-03-03');

    resolve(ReminderSender::class)->send($this->subscription->id, ReminderReason::BeforeEnd, 7);

    Mail::assertSent(SubscriptionReminderMail::class, 2);
    Mail::assertSent(SubscriptionReminderMail::class, static fn (SubscriptionReminderMail $mail): bool => $mail->hasTo('tu@contoh.test'));
    Mail::assertSent(SubscriptionReminderMail::class, function (SubscriptionReminderMail $mail): bool {
        if (! $mail->hasTo('admin-satu@contoh.test')) {
            return false;
        }

        $html = $mail->render();

        expect($mail->envelope()->subject)->toEndWith('berakhir 7 hari lagi')
            ->and($mail->envelope()->subject)->toStartWith('Masa coba SPMB ')
            ->and($html)->toContain('Halo, Admin Satu')
            ->toContain('berakhir pada 10 Maret 2027')
            ->toContain('halaman Langganan')
            ->toContain('Bayar langganan')
            ->toContain('://a.test/langganan')
            ->not->toContain('subscription')
            ->not->toContain('trial')
            ->not->toContain('grace');

        return true;
    });
});

it('sends the WhatsApp text through the fake driver only', function (): void {
    ($this->at)('2027-03-09');
    $fake = resolve(FakeWhatsApp::class);

    resolve(ReminderSender::class)->send($this->subscription->id, ReminderReason::BeforeEnd, 1);

    expect($fake->messages())->toHaveCount(1)
        ->and($fake->messages()[0]['to'])->toBe('6281200000001')
        ->and($fake->messages()[0]['text'])->toContain('berakhir besok (10 Maret 2027)')
        ->toContain('://a.test/langganan');
});

it('sends no WhatsApp with the driver none, nor with fonnte, and makes no HTTP request', function (string $driver, string $outcome): void {
    Http::fake();
    $this->settings->set('platform.whatsapp.driver', $driver);
    ($this->at)('2027-03-09');
    $fake = resolve(FakeWhatsApp::class);

    $reminder = resolve(ReminderSender::class)->send($this->subscription->id, ReminderReason::BeforeEnd, 1);

    expect($reminder?->channels)->toBe(['mail' => 'sent', 'whatsapp' => $outcome])
        ->and($fake->messages())->toBe([]);
    Http::assertNothingSent();
})->with([
    'none' => ['none', 'skipped:driver_none'],
    'fonnte' => ['fonnte', 'skipped:driver_not_ready'],
]);

it('records a school without a number or a Super Admin email', function (): void {
    schoolSetting('a', 'school.identity.whatsapp', null);
    $this->school->execute(fn () => $this->admin->forceFill(['deactivated_at' => now()])->save());
    School::forgetCurrent();
    ($this->at)('2027-03-09');

    $reminder = resolve(ReminderSender::class)->send($this->subscription->id, ReminderReason::BeforeEnd, 1);

    expect($reminder?->channels)->toBe(['mail' => 'skipped:no_recipient', 'whatsapp' => 'skipped:no_number']);
    Mail::assertNothingSent();
});

it('sends nothing for a day that is not configured or a subscription that is gone', function (): void {
    ($this->at)('2027-03-05');
    $sender = resolve(ReminderSender::class);

    expect($sender->send($this->subscription->id, ReminderReason::BeforeEnd, 7))->toBeNull()
        ->and($sender->send($this->subscription->id, ReminderReason::BeforeEnd, 5))->toBeNull()
        ->and($sender->send('00000000-0000-7000-8000-000000000000', ReminderReason::BeforeEnd, 5))->toBeNull();

    Mail::assertNothingSent();
    expect(Subscription::query()->count())->toBe(1);
});
