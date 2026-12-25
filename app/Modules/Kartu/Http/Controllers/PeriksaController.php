<?php

declare(strict_types=1);

namespace App\Modules\Kartu\Http\Controllers;

use App\Http\Frontend\SchoolBranding;
use App\Models\User;
use App\Modules\Kartu\Cards\CardTokenService;
use App\Modules\Kartu\Contracts\CardAttendance;
use App\Modules\Kartu\Models\CardToken;
use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pendaftaran\Models\Registration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * The public check page of a card (`/kartu/{token}`, D-247): whoever scans the QR code sees whether the card is valid,
 * with only the number, name, class and wave. A revoked or unknown token gets one neutral answer (state `invalid`,
 * HTTP 404), so the page never tells which tokens once existed. A cancelled registration says so. Staff who may see
 * registrations also get a link to the registration. Private, never cached or indexed, and throttled per visitor.
 */
final readonly class PeriksaController
{
    public const string STATE_VALID = 'valid';

    public const string STATE_CANCELLED = 'cancelled';

    public const string STATE_INVALID = 'invalid';

    /** Name of the staff registration page (R13); the link appears once that page exists. */
    public const string STAFF_PAGE = 'pendaftar.show';

    public function __invoke(Request $request, CardTokenService $tokens, string $token): Response
    {
        $card = $tokens->resolve($token);
        $registration = $card instanceof CardToken ? $card->registration : null;
        $state = match (true) {
            ! $registration instanceof Registration => self::STATE_INVALID,
            $registration->status === RegistrationStatus::Cancelled => self::STATE_CANCELLED,
            default => self::STATE_VALID,
        };

        $response = Inertia::render('Kartu/Periksa', [
            'title' => __('KartuPeriksa.title'),
            'state' => $state,
            'school' => SchoolBranding::current()->name(),
            'card' => $registration instanceof Registration ? $this->details($registration) : null,
            'staffUrl' => $registration instanceof Registration ? $this->staffUrl($request, $registration) : null,
            'attendance' => $card instanceof CardToken && $state === self::STATE_VALID ? $this->attendance($request, $card) : null,
            // No SEO tags: the page is never indexed (header below), and canonical or hreflang links would repeat the
            // token and need the route parameter that the site's SEO helper does not pass.
            'seo' => null,
        ])->toResponse($request);

        $response->setStatusCode($state === self::STATE_INVALID ? 404 : 200);
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');

        return $response;
    }

    /**
     * Only what is needed to match the card to the child in front of you: never NIK, NISN, KK or birth date.
     *
     * @return array{number: string, name: string, classType: string|null, wave: string|null}
     */
    private function details(Registration $registration): array
    {
        $registration->loadMissing(['student', 'classType', 'wave']);

        return [
            'number' => $registration->registration_number,
            'name' => $registration->student->full_name,
            'classType' => $registration->classType->translated('name'),
            'wave' => $registration->wave->translated('name'),
        ];
    }

    private function staffUrl(Request $request, Registration $registration): ?string
    {
        $user = $request->user('web');

        if ($user === null || ! $user->can('pendaftar.view') || ! Route::has(self::STAFF_PAGE)) {
            return null;
        }

        return route(self::STAFF_PAGE, ['registration' => $registration->id]);
    }

    /**
     * The test attendance of this applicant for staff who record it, through the Tes module (CardAttendance). Opening
     * the page only shows it; recording is its own button (D-151).
     *
     * @return array<string, mixed>|null
     */
    private function attendance(Request $request, CardToken $card): ?array
    {
        $user = $request->user('web');

        if (! $user instanceof User || ! app()->bound(CardAttendance::class)) {
            return null;
        }

        return resolve(CardAttendance::class)->forStaff($card->registration, $card->token, $user);
    }
}
