<?php

declare(strict_types=1);

namespace App\Modules\Pengumuman\Applicant;

use App\Http\Frontend\Locales;
use App\Http\Frontend\PublicRoute;
use App\Modules\Pendaftaran\Applicant\Contracts\StatusResult;
use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pendaftaran\Form\ApplicantForm;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pengaturan\Models\ClassType;
use App\Modules\Pengaturan\Support\SchoolTime;
use App\Modules\Pengumuman\Models\AdmissionResult;
use App\Modules\Pengumuman\Models\Announcement;
use App\Modules\Pengumuman\Providers\PengumumanServiceProvider;
use App\Platform\Modules\ModuleManager;
use App\Platform\Settings\Contracts\SchoolSettings;
use App\Support\Casts\Translations;
use Carbon\CarbonImmutable;

/**
 * The applicant's result in the language of the request (D-124, D-156): only when it is approved and attached to an
 * announcement the public can read now, and the registration is not cancelled. Read each time from the database, so an
 * announcement that is withdrawn or not yet due hides the result at once. Holds no state (Octane).
 */
final readonly class ApplicantResult implements StatusResult
{
    public function __construct(private ModuleManager $modules, private SchoolSettings $settings, private SchoolTime $time) {}

    public function forApplicant(Registration $registration): ?array
    {
        if (! $this->modules->isEnabled(PengumumanServiceProvider::KEY) || $registration->status === RegistrationStatus::Cancelled || $registration->trashed()) {
            return null;
        }

        $result = AdmissionResult::query()
            ->where('registration_id', $registration->id)
            ->with(['announcement', 'outcome', 'classType'])
            ->first();
        $announcement = $result?->announcement;

        if (! $result instanceof AdmissionResult || ! $announcement instanceof Announcement || ! $result->isShown()) {
            return null;
        }

        $locale = Locales::current();
        /** @var array{id: string, en?: string|null, ar?: string|null}|null $next */
        $next = $this->settings->get('results.note');

        return [
            'code' => $result->outcome->code,
            'label' => $result->outcome->labelIn($locale),
            'placed' => $result->outcome->is_placed,
            'className' => $result->outcome->is_placed ? $this->className($result->classType, $locale) : null,
            'note' => $result->note,
            'nextNote' => Translations::in($next, $locale),
            'announcement' => [
                'title' => Translations::in($announcement->title, $locale) ?? '',
                'url' => route(PublicRoute::name(PengumumanServiceProvider::PUBLIC_DETAIL, $locale), $announcement->slug, false),
                'publishedOn' => $this->day($announcement, $locale),
            ],
        ];
    }

    private function className(?ClassType $class, string $locale): ?string
    {
        return $class instanceof ClassType ? ApplicantForm::translated($locale, $class->name, $class->name_en, $class->name_ar) : null;
    }

    /** The day it became public, in the school's time zone. */
    private function day(Announcement $announcement, string $locale): string
    {
        return CarbonImmutable::parse($announcement->publish_at ?? now())
            ->setTimezone($this->time->zone())
            ->settings(['locale' => $locale])
            ->translatedFormat('j F Y');
    }
}
