<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Billing\Enums\ReminderReason;
use App\Central\Billing\Enums\SubscriptionStatus;
use App\Central\Billing\Models\Subscription;
use App\Central\Billing\Models\SubscriptionReminder;
use App\Central\Billing\Notifications\SubscriptionReminderMail;
use App\Central\Billing\Notifications\WhatsApp\FakeWhatsApp;
use App\Central\Billing\Reminders\ReminderSender;
use App\Central\Billing\Reminders\SendSubscriptionReminder;
use App\Central\Billing\Subscriptions\SubscriptionChanges;
use App\Central\Models\School;
use App\Platform\Settings\Contracts\PlatformSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Mail;
use Tests\Support\StaffAccounts;

/**
 * Subscription reminders (D-234, SendSubscriptionReminder): school A's reminder goes only to A's Super Admins, A's
 * own address and A's WhatsApp number, with a link to A's host, writes only A's reminder row, and leaves the current
 * school as it found it (none in a worker). The job carries ids, never a school or subscription object.
 */
beforeEach(function (): void {
    Mail::fake();
    resolve(PlatformSettings::class)->set('platform.subscription.reminder_days', [7]);
    resolve(PlatformSettings::class)->set('platform.whatsapp.driver', 'fake');

    foreach (['a', 'b'] as $key) {
        school($key, false)->execute(static function () use ($key): void {
            StaffAccounts::make(SchoolRole::SuperAdmin, attributes: ['email' => "admin-{$key}@contoh.test"]);
        });
        schoolSetting($key, 'school.identity.email', "tu-{$key}@contoh.test");
        schoolSetting($key, 'school.identity.whatsapp', $key === 'a' ? '6281200000001' : '6281200000002');
    }

    School::forgetCurrent();
    $ends = CarbonImmutable::parse('2027-03-10');
    $changes = resolve(SubscriptionChanges::class);
    $this->mine = $changes->start(school('a', false), null, SubscriptionStatus::Active, $ends->subYear(), $ends);
    $this->other = $changes->start(school('b', false), null, SubscriptionStatus::Active, $ends->subYear(), $ends);
    Date::setTestNow(CarbonImmutable::parse('2027-03-03 08:00', 'Asia/Jakarta'));
});

afterEach(function (): void {
    Date::setTestNow();
    School::forgetCurrent();
});

it('reminds only its own school and leaves no school current behind', function (): void {
    $fake = resolve(FakeWhatsApp::class);

    new SendSubscriptionReminder($this->mine->id, ReminderReason::BeforeEnd, 7)->handle(resolve(ReminderSender::class));

    expect(School::current())->toBeNull()
        ->and(SubscriptionReminder::query()->pluck('school_id')->all())->toBe([school('a', false)->id])
        ->and($fake->messages())->toHaveCount(1)
        ->and($fake->messages()[0]['to'])->toBe('6281200000001')
        ->and($fake->messages()[0]['text'])->toContain('://a.test/langganan')->not->toContain('b.test');

    Mail::assertSent(SubscriptionReminderMail::class, 2);
    Mail::assertNotSent(SubscriptionReminderMail::class, static fn (SubscriptionReminderMail $mail): bool => $mail->hasTo('admin-b@contoh.test') || $mail->hasTo('tu-b@contoh.test'));
    Mail::assertSent(SubscriptionReminderMail::class, static fn (SubscriptionReminderMail $mail): bool => $mail->hasTo('admin-a@contoh.test')
        && $mail->reminder->actionUrl !== null
        && str_contains($mail->reminder->actionUrl, '://a.test/'));

    // Run while school B is current (a sync run): B is current again afterwards and B's reminder is B's own.
    school('b');
    new SendSubscriptionReminder($this->other->id, ReminderReason::BeforeEnd, 7)->handle(resolve(ReminderSender::class));

    expect(School::current()?->id)->toBe(school('b', false)->id)
        ->and(SubscriptionReminder::query()->where('subscription_id', $this->other->id)->value('school_id'))->toBe(school('b', false)->id);
    Mail::assertSent(SubscriptionReminderMail::class, static fn (SubscriptionReminderMail $mail): bool => $mail->hasTo('admin-b@contoh.test')
        && str_contains((string) $mail->reminder->actionUrl, '://b.test/'));
});

it('carries only ids and plain values', function (): void {
    $payload = serialize(new SendSubscriptionReminder($this->mine->id, ReminderReason::StatusChanged, status: SubscriptionStatus::Grace));

    expect($payload)->toContain($this->mine->id)
        ->not->toContain(Subscription::class)
        ->not->toContain(School::class);
});
