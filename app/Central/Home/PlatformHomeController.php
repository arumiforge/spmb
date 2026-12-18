<?php

declare(strict_types=1);

namespace App\Central\Home;

use App\Auth\Accounts;
use App\Central\Models\PlatformUser;
use App\Http\Frontend\PublicRoute;
use App\Http\Frontend\Translations;
use App\Http\Middleware\EnableSsr;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The home page of a central host (`/`, D-167): a signed-in Platform Admin (guard `platform`) sees the platform
 * home with central figures only (PlatformDashboard); everyone else, a school account included (it never counts on
 * a central host, D-206), sees the portal's front page in Indonesian (PlatformLandingController).
 *
 * The route carries `locale:id` and `ssr` for the front page; the Platform Admin page is a staff page, so it turns
 * both off again (rendered in the browser, no public language links).
 */
final readonly class PlatformHomeController
{
    public function __construct(private PlatformDashboard $dashboard) {}

    public function __invoke(Request $request): Response
    {
        $user = Accounts::current();

        if (! $user instanceof PlatformUser) {
            return resolve(PlatformLandingController::class)($request);
        }

        $request->attributes->set(EnableSsr::ATTRIBUTE, false);
        $request->attributes->set(PublicRoute::ATTRIBUTE, false);
        Translations::share($request, 'PlatformBeranda');
        // R9 billing overview
        Translations::share($request, 'BillingBeranda');
        // R9 billing overview end

        return Inertia::render('Platform/Beranda', [
            'title' => __('PlatformBeranda.title'),
            'description' => __('PlatformBeranda.description'),
            'name' => $user->name,
            'schools' => $this->dashboard->schoolCounts(),
            'schoolsUrl' => $this->dashboard->schoolsUrl(),
            'runs' => $this->dashboard->latestRuns(),
            'failedDomains' => $this->dashboard->failedDomains(),
            'links' => $this->dashboard->links(),
            // R9 billing overview
            'billing' => $this->dashboard->billing(),
            // R9 billing overview end
        ]);
    }
}
