<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Http\Controllers;

use App\Http\Frontend\Locales;
use App\Http\Frontend\PublicRoute;
use App\Modules\Pendaftaran\Access\AccessLink;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pendaftaran\Submit\SubmittedRegistration;
use App\Modules\Pengaturan\Forms\StandardFlow;
use Illuminate\Contracts\Session\Session;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The finish page after submit (`/daftar/selesai`, `/en/…`, `/ar/…`; D-241): the registration number, name, class
 * and wave, the next steps of the applicant flow and the private access link. What it shows is a one-time session
 * value (put by SubmitController): a reload shows "already sent" and points to Cek Status, so the link is shown once.
 * Without a submit in this session the page sends the visitor to the form.
 */
final class SelesaiController
{
    /** One-time value: the registration just sent and its raw access token. */
    public const string SESSION_KEY = 'pendaftaran.selesai';

    /** Stays for the session: this session sent a registration (a reload shows "already sent"). */
    public const string SENT_KEY = 'pendaftaran.selesai_terkirim';

    public static function remember(Session $session, SubmittedRegistration $submitted, string $locale): void
    {
        $session->put(self::SESSION_KEY, [
            'registration_id' => $submitted->registration->id,
            'token' => $submitted->accessToken,
            'duplicate' => $submitted->possibleDuplicate,
            'locale' => $locale,
        ]);
        $session->put(self::SENT_KEY, true);
    }

    public static function hasPending(Session $session): bool
    {
        return $session->has(self::SESSION_KEY) || $session->get(self::SENT_KEY) === true;
    }

    public function __invoke(Session $session): Response|RedirectResponse
    {
        $locale = Locales::current();
        $value = $session->pull(self::SESSION_KEY);
        $registration = null;
        $token = null;
        $duplicate = false;

        if (is_array($value) && is_int($value['registration_id'] ?? null) && is_string($value['token'] ?? null)) {
            $registration = Registration::query()->with(['student', 'classType', 'wave'])->find($value['registration_id']);
            $token = $value['token'];
            $duplicate = ($value['duplicate'] ?? false) === true;
        }

        if (! $registration instanceof Registration && $session->get(self::SENT_KEY) !== true) {
            return redirect()->to(route(PublicRoute::name('pendaftaran.formulir', $locale)));
        }

        return Inertia::render('Pendaftaran/Selesai', [
            'title' => trans($registration instanceof Registration ? 'PendaftaranKirim.title' : 'PendaftaranKirim.again.title'),
            'registration' => $registration instanceof Registration ? [
                'number' => $registration->registration_number,
                'name' => $registration->student->full_name ?? '',
                'class' => $registration->classType?->translated('name', $locale),
                'wave' => $registration->wave?->translated('name', $locale),
            ] : null,
            'accessLink' => $registration instanceof Registration && $token !== null ? AccessLink::forToken($token, $locale) : null,
            'duplicateHint' => $duplicate ? trans('PendaftaranAturan.duplicate.hint') : null,
            'nextSteps' => $registration instanceof Registration ? $this->nextSteps() : [],
            'statusUrl' => AccessLink::status($locale),
            'homeUrl' => Route::has(PublicRoute::name(PublicRoute::HOME, $locale)) ? route(PublicRoute::name(PublicRoute::HOME, $locale)) : url('/'),
        ]);
    }

    /**
     * The enabled stages after registration, as short texts in the page's language.
     *
     * @return list<array{key: string, title: string, text: string}>
     */
    private function nextSteps(): array
    {
        $steps = [];

        foreach (StandardFlow::current()['stages'] as $stage) {
            if (! $stage['enabled'] || $stage['key'] === 'registration') {
                continue;
            }

            $title = 'PendaftaranKirim.steps.'.$stage['key'].'.title';

            if (trans($title) === $title) {
                continue;
            }

            $steps[] = [
                'key' => $stage['key'],
                'title' => trans($title),
                'text' => trans('PendaftaranKirim.steps.'.$stage['key'].'.text'),
            ];
        }

        return $steps;
    }
}
