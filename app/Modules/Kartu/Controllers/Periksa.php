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

/**
 * Card checks: the public page a QR code opens (/kartu/<token>, minimal data,
 * FR-CARD-02) and the staff lookup by card code or registration number.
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
            'links' => ['home' => site_url('/')],
        ]), lang: PublicProps::lang(['Kartu']), viewData: ['title' => lang('Kartu.checkTitle') . ' · ' . setting('School.name')]);

        $response->setHeader('Cache-Control', 'private, no-store')->setHeader('X-Robots-Tag', 'noindex');

        return match ($state) {
            'throttled' => $response->setStatusCode(429),
            'invalid'   => $response->setStatusCode(404),
            default     => $response,
        };
    }

    public function lookup(): string
    {
        $query  = trim((string) $this->request->getGet('q'));
        $result = null;

        if ($query !== '') {
            $result = $this->find($query);
        }

        return view('Modules\Kartu\Views\admin\lookup', [
            'title'       => lang('Kartu.lookupTitle'),
            'subtitle'    => lang('Kartu.lookupIntro'),
            'breadcrumbs' => [['label' => 'Dasbor', 'url' => 'admin'], ['label' => 'Pendaftaran'], ['label' => lang('Kartu.lookupTitle')]],
            'lookup'      => ['query' => $query, 'result' => $result],
        ]);
    }

    /**
     * Resolves a pasted card URL, a bare card code or a registration number.
     *
     * @return array{found: bool, card?: string, applicant?: array<string, mixed>, details?: array<string, string>, token?: array<string, mixed>|null}
     */
    private function find(string $query): array
    {
        $code = $query;

        if (preg_match('#/kartu/([A-Za-z0-9_-]+)#', $query, $m) === 1) {
            $code = $m[1];
        }

        $tokens    = model(CardTokenModel::class);
        $applicant = null;
        $card      = 'none';
        $row       = preg_match('/\A[A-Za-z0-9_-]{20,64}\z/', $code) === 1 ? $tokens->findByToken($code) : null;

        if ($row !== null) {
            $applicant = model(RegistrationModel::class, false)->withStudent((int) $row['registration_id']);
            $card      = $row['revoked_at'] === null ? 'valid' : 'revoked';

            if ($card === 'valid') {
                $tokens->touch((int) $row['id']);
            }
        } else {
            $applicant = model(RegistrationModel::class, false)->findByNumber(mb_substr($query, 0, 30));
            $row       = $applicant === null ? null : $tokens->activeFor((int) $applicant['id']);
            $card      = $row === null ? 'none' : 'valid';
        }

        if ($applicant === null) {
            return ['found' => false];
        }

        return [
            'found'     => true,
            'card'      => $card,
            'applicant' => $applicant,
            'details'   => CardPdf::details($applicant),
            'token'     => $row,
        ];
    }
}
