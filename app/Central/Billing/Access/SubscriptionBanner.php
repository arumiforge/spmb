<?php

declare(strict_types=1);

namespace App\Central\Billing\Access;

use App\Central\Billing\Enums\SubscriptionStatus;
use App\Central\Billing\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Facades\Route;

/**
 * Data of the subscription banner (D-232), shared as the page prop `subscriptionBanner` by SubscriptionGate for signed-in
 * staff while the school is in grace, read_only or suspended. Texts are ready to show; a user who may open the
 * school's Langganan page (`sistem.langganan`, Super Admin) gets its link, everyone else is told whom to ask.
 */
final class SubscriptionBanner
{
    /**
     * @return array{state: string, endsOn: string, title: string, message: string, actionLabel: string|null, actionUrl: string|null}|null
     */
    public static function data(?Subscription $subscription, ?User $user): ?array
    {
        if (! $subscription instanceof Subscription || ! $user instanceof User) {
            return null;
        }

        $key = match ($subscription->status) {
            SubscriptionStatus::Grace => 'grace',
            SubscriptionStatus::ReadOnly => 'readOnly',
            SubscriptionStatus::Suspended => 'suspended',
            default => null,
        };

        if ($key === null) {
            return null;
        }

        $url = self::payUrl($user);
        $message = strtr((string) __('BillingSekolah.banner.'.$key.'.message'), [
            '{date}' => $subscription->ends_on->translatedFormat('j F Y'),
        ]);

        return [
            'state' => $subscription->status->value,
            'endsOn' => $subscription->ends_on->toDateString(),
            'title' => (string) __('BillingSekolah.banner.'.$key.'.title'),
            'message' => $message.' '.__($url === null ? 'BillingSekolah.banner.ask' : 'BillingSekolah.banner.pay'),
            'actionLabel' => $url === null ? null : (string) __('BillingSekolah.banner.action'),
            'actionUrl' => $url,
        ];
    }

    /**
     * The Langganan page for a user who may pay, null otherwise (or while the page does not exist yet).
     */
    public static function payUrl(?User $user): ?string
    {
        if (! $user instanceof User || ! Route::has('langganan') || ! $user->can('sistem.langganan')) {
            return null;
        }

        return route('langganan', absolute: false);
    }
}
