<?php

declare(strict_types=1);

namespace Modules\Kartu\Controllers;

use App\Controllers\BaseController;
use App\Libraries\Inertia\Inertia;
use App\Libraries\Inertia\PublicProps;
use CodeIgniter\HTTP\ResponseInterface;
use Modules\Kartu\Models\CardTokenModel;
use Modules\Kartu\Services\CardPdf;
use Modules\Pendaftaran\Models\RegistrationModel;
use Modules\Tes\Libraries\TestSchedule;
use Modules\Tes\Models\TestAssignmentModel;

/**
 * The public page a QR code opens (/kartu/<token>, minimal data, FR-CARD-02). Staff find a card by its
 * code on the card list (Daftar).
 */
class Periksa extends BaseController
{
    /**
     * Checks per IP address per minute on the public page.
     */
    public const CHECKS_PER_MINUTE = 30;

    public static function throttleKey(string $ip): string
    {
        return 'kartu-' . md5($ip);
    }

    /**
     * GET /kartu/<token>: React page `Kartu/Periksa` (state valid, cancelled, invalid or throttled).
     */
    public function show(string $token): ResponseInterface
    {
        $state = 'invalid';
        $card  = null;
        $id    = null;

        if (! service('throttler')->check(self::throttleKey($this->request->getIPAddress()), self::CHECKS_PER_MINUTE, MINUTE)) {
            $state = 'throttled';
        } else {
            $tokens    = model(CardTokenModel::class);
            $row       = $tokens->findByToken($token);
            $applicant = $row === null ? null : model(RegistrationModel::class, false)->withStudent((int) $row['registration_id']);

            if ($row !== null && $row['revoked_at'] === null && $applicant !== null) {
                $tokens->touch((int) $row['id']);
                $state = $applicant['status'] === 'cancelled' ? 'cancelled' : 'valid';
                $card  = CardPdf::details($applicant);
                $id    = (int) $applicant['id'];
            }
        }

        $user = auth()->loggedIn() ? auth()->user() : null;

        // Never more than number, name, class and wave here (UU PDP); staff get a link to the full record.
        $response = Inertia::render('Kartu/Periksa', PublicProps::with([
            'check' => [
                'state'     => $state,
                'number'    => $card['number'] ?? null,
                'name'      => $card['name'] ?? null,
                'className' => $card['className'] ?? null,
                'wave'      => $card['wave'] ?? null,
                'staffLink' => $id !== null && $user !== null && $user->can('pendaftar.view') ? url_to('pendaftar.detail', $id) : null,
            ],
            'attendance' => $state === 'valid' && $id !== null && $user !== null && $user->can('tes.kehadiran') ? self::attendance($id) : null,
            'links'      => ['home' => site_url('/')],
        ]), lang: PublicProps::lang(['Kartu']), viewData: ['title' => lang('Kartu.checkTitle') . ' · ' . setting('School.name')]);

        $response->setHeader('Cache-Control', 'private, no-store')->setHeader('X-Robots-Tag', 'noindex');

        return match ($state) {
            'throttled' => $response->setStatusCode(429),
            'invalid'   => $response->setStatusCode(404),
            default     => $response,
        };
    }

    /**
     * Test attendance for signed-in staff with tes.kehadiran (D-061): the participant's session and state, the
     * "Catat Hadir" action (posts to the session's roster, which then shows the participant) and the roster link.
     * Null when the Tes module is off.
     *
     * @return array{session: string|null, status: string|null, recordUrl: string|null, rosterUrl: string|null, registrationId: int}|null
     */
    private static function attendance(int $registrationId): ?array
    {
        if (! service('modules')->isEnabled('Tes')) {
            return null;
        }

        $seat = model(TestAssignmentModel::class, false)->forRegistration($registrationId);

        if ($seat === null) {
            return ['session' => null, 'status' => null, 'recordUrl' => null, 'rosterUrl' => null, 'registrationId' => $registrationId];
        }

        $session = (int) $seat['session_id'];

        return [
            'session'        => TestSchedule::sessionLabel($seat),
            'status'         => (string) $seat['status'],
            'recordUrl'      => url_to('tes.kehadiran.catat', $session),
            'rosterUrl'      => url_to('tes.kehadiran.sesi', $session) . '?peserta=' . $registrationId,
            'registrationId' => $registrationId,
        ];
    }
}
