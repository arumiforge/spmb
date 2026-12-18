<?php

declare(strict_types=1);

namespace Tests\Feature\Central\Billing\Payments\Support;

use App\Central\Billing\Enums\PaymentMethod;
use App\Central\Billing\Enums\SubscriptionStatus;
use App\Central\Billing\Models\Payment;
use App\Central\Billing\Models\Subscription;
use App\Central\Billing\Payments\PaymentDecisions;
use App\Central\Billing\Payments\PaymentInput;
use App\Central\Billing\Subscriptions\SubscriptionChanges;
use App\Central\Models\School;
use App\Platform\Plans\PlanPeriod;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Tests\Support\BillingFixtures;

/**
 * Subscriptions, payment input and real proof files for the payment tests (R9, D-233). The proof files are real
 * files on disk (not Laravel's fake uploads), so the mime type is read from the content, as in production.
 */
final class PaymentFixtures
{
    /** A 1x1 PNG. */
    private const string PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

    public static function subscription(
        School $school,
        PlanPeriod $period = PlanPeriod::Yearly,
        string $endsOn = '2027-03-31',
        SubscriptionStatus $status = SubscriptionStatus::Active,
        string $planCode = 'dasar',
    ): Subscription {
        $endsAt = CarbonImmutable::parse($endsOn);

        return resolve(SubscriptionChanges::class)->start(
            $school,
            BillingFixtures::plan($planCode, $period),
            $status,
            $endsAt->subYear()->addDay(),
            $endsAt,
        );
    }

    public static function input(string $amount = '1200000', string $paidOn = '2027-03-12'): PaymentInput
    {
        return new PaymentInput(PaymentMethod::Transfer, $amount, CarbonImmutable::parse($paidOn), 'TRF-001', 'Lunas');
    }

    public static function pending(Subscription $subscription): Payment
    {
        return resolve(PaymentDecisions::class)->submit($subscription, self::input(), self::png());
    }

    public static function png(string $name = 'bukti.png'): UploadedFile
    {
        return self::file($name, base64_decode(self::PNG, true));
    }

    public static function pdf(string $name = 'bukti.pdf', int $bytes = 2048): UploadedFile
    {
        $body = "%PDF-1.4\n";

        return self::file($name, $body.str_repeat('0', max(0, $bytes - strlen($body) - 6))."\n%%EOF");
    }

    /** A file whose content and real mime type do not match its name. */
    public static function file(string $name, string $content): UploadedFile
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'b1-proof-');
        file_put_contents($path, $content);

        return new UploadedFile($path, $name, null, null, true);
    }
}
