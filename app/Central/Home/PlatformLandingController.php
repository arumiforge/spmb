<?php

declare(strict_types=1);

namespace App\Central\Home;

use App\Http\Frontend\SchoolBranding;
use App\Http\Frontend\Translations;
use App\Platform\Settings\Contracts\PlatformSettings;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The portal's own front page for visitors on a central host (D-166, D-167): what the admission service is, what
 * it offers a school, how a school joins and how to reach Arumi Studios. `/` (Indonesian, through
 * PlatformHomeController), `/en` and `/ar` (right to left), rendered on the server like a school's public pages
 * (D-109, D-142). The routes carry `locale:<code>` and `ssr`; the texts are in lang/{id,en,ar}/PlatformLanding.php.
 * No school is named here: the contact details come from the platform settings `platform.identity.*`.
 */
final readonly class PlatformLandingController
{
    public function __construct(private PlatformSettings $settings) {}

    public function __invoke(Request $request): Response
    {
        Translations::share($request, 'PlatformLanding');

        return Inertia::render('Platform/Landing', [
            'title' => __('PlatformLanding.title', ['name' => SchoolBranding::current()->name()]),
            'contact' => $this->contact(),
        ]);
    }

    /**
     * The business name, email and phone of the platform (`platform.identity.*`), empty when not filled in yet.
     *
     * @return array{name: string, email: string, phone: string, phoneHref: string}
     */
    private function contact(): array
    {
        $phone = $this->text('platform.identity.phone');
        $digits = preg_replace('/[^0-9+]/', '', $phone) ?? '';

        return [
            'name' => $this->text('platform.identity.name'),
            'email' => $this->text('platform.identity.email'),
            'phone' => $phone,
            'phoneHref' => $digits === '' ? '' : 'tel:'.$digits,
        ];
    }

    private function text(string $key): string
    {
        $value = $this->settings->get($key);

        return is_string($value) ? trim($value) : '';
    }
}
