<?php

declare(strict_types=1);

namespace App\Central\Billing\Http\Subscriptions;

use App\Central\Models\School;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Platform "Langganan" (D-230): every school's subscription and one school's subscription with its full history,
 * on the central hosts only (guard platform, active Platform Admin through SchoolPolicy).
 */
final readonly class SubscriptionController
{
    public const string INDEX = '/langganan';

    public function __construct(private SubscriptionPresenter $presenter) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', School::class);

        return Inertia::render('Platform/Langganan/Index', [
            'schools' => $this->presenter->table($request),
            'statuses' => SubscriptionPresenter::statusOptions(),
            'title' => SubscriptionCopy::get('title'),
            'description' => SubscriptionCopy::get('description'),
            'breadcrumbs' => [['label' => SubscriptionCopy::get('title')]],
        ]);
    }

    public function show(School $school): Response
    {
        Gate::authorize('view', $school);

        return Inertia::render('Platform/Langganan/Show', [
            ...$this->presenter->detail($school),
            'title' => $school->name,
            'description' => SubscriptionCopy::get('showDescription'),
            'breadcrumbs' => [
                ['label' => SubscriptionCopy::get('title'), 'url' => self::INDEX],
                ['label' => $school->name],
            ],
        ]);
    }

    public static function path(School $school): string
    {
        return self::INDEX.'/'.$school->slug;
    }
}
