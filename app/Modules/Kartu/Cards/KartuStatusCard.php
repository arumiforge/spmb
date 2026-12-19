<?php

declare(strict_types=1);

namespace App\Modules\Kartu\Cards;

use App\Http\Frontend\Locales;
use App\Http\Frontend\PublicRoute;
use App\Modules\Kartu\Providers\KartuServiceProvider;
use App\Modules\Pendaftaran\Applicant\Contracts\StatusCard;
use App\Modules\Pendaftaran\Models\Registration;
use App\Platform\Modules\ModuleManager;
use Illuminate\Support\Facades\Route;

/**
 * The card area of the applicant's status page (D-246, D-247): no area while the module is off; otherwise the
 * download link, or the reason the card is not available yet (cancelled, or waiting for the committee's check).
 */
final readonly class KartuStatusCard implements StatusCard
{
    public const string DOWNLOAD_ROUTE = 'cek-status.kartu';

    public function __construct(private ModuleManager $modules, private CardAvailability $availability) {}

    public function forApplicant(Registration $registration): ?array
    {
        if (! $this->modules->isEnabled(KartuServiceProvider::KEY)) {
            return null;
        }

        $reason = $this->availability->reasonFor($registration);

        return [
            'available' => $reason === null,
            'url' => $reason === null ? self::localUrl(self::DOWNLOAD_ROUTE) : null,
            'reason' => $reason === null ? null : (string) __('Kartu.reasons.'.$reason),
        ];
    }

    /** URL of a public route in the current language, falling back to the Indonesian one. */
    public static function localUrl(string $name): string
    {
        $local = PublicRoute::name($name, Locales::current());

        return route(Route::has($local) ? $local : $name);
    }
}
