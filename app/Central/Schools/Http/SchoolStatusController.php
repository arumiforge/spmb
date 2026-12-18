<?php

declare(strict_types=1);

namespace App\Central\Schools\Http;

use App\Central\Billing\Enums\SubscriptionStatus;
use App\Central\Billing\Http\Subscriptions\SubscriptionActionController;
use App\Central\Billing\Models\Subscription;
use App\Central\Billing\Subscriptions\BillingClock;
use App\Central\Billing\Subscriptions\SubscriptionChanges;
use App\Central\Models\School;
use App\Central\Schools\Copy;
use App\Central\Schools\SchoolChanges;
use App\Enums\SchoolStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Suspend, re-activate or archive a school (D-219, D-230). A school with a subscription changes through its
 * subscription (SubscriptionChanges, with the reason the admin types; the school status follows); a school without
 * one keeps the plain status change of R7, audited in the central audit log. A school still being provisioned has no
 * status actions (it becomes active when its run finishes).
 */
final readonly class SchoolStatusController
{
    public function __construct(
        private SchoolChanges $changes,
        private SubscriptionChanges $subscriptions,
        private BillingClock $clock,
    ) {}

    public function suspend(Request $request, School $school): RedirectResponse
    {
        return $this->change($request, $school, SchoolStatus::Suspended, 'suspended');
    }

    public function activate(Request $request, School $school): RedirectResponse
    {
        return $this->change($request, $school, SchoolStatus::Active, 'activated');
    }

    public function archive(Request $request, School $school): RedirectResponse
    {
        return $this->change($request, $school, SchoolStatus::Archived, 'archived');
    }

    /**
     * The subscription status a school status action means.
     */
    public static function subscriptionStatus(SchoolStatus $to): SubscriptionStatus
    {
        return match ($to) {
            SchoolStatus::Suspended => SubscriptionStatus::Suspended,
            SchoolStatus::Archived => SubscriptionStatus::Archived,
            SchoolStatus::Active, SchoolStatus::Provisioning => SubscriptionStatus::Active,
        };
    }

    private function change(Request $request, School $school, SchoolStatus $to, string $message): RedirectResponse
    {
        Gate::authorize('update', $school);

        $subscription = Subscription::query()->where('school_id', $school->id)->first();

        if ($subscription instanceof Subscription && $school->status !== SchoolStatus::Provisioning) {
            $target = self::subscriptionStatus($to);

            if (! SubscriptionChanges::allowsManual($subscription, $target)) {
                return $this->refuse($school);
            }

            $data = $request->validate(SubscriptionActionController::reasonRules(), SubscriptionActionController::reasonMessages());
            $reason = is_string($data['reason'] ?? null) ? trim($data['reason']) : '';
            $this->subscriptions->transition($subscription, $target, $reason, $this->clock->today($school));
        } else {
            if (! SchoolChanges::allows($school, $to)) {
                return $this->refuse($school);
            }

            $this->changes->setStatus($school, $to);
        }

        Inertia::flash('success', Copy::get($message, ['name' => $school->name]));

        return redirect(SchoolController::path($school));
    }

    private function refuse(School $school): RedirectResponse
    {
        Inertia::flash('error', Copy::get('statusRefused'));

        return redirect(SchoolController::path($school));
    }
}
