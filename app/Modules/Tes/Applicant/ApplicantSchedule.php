<?php

declare(strict_types=1);

namespace App\Modules\Tes\Applicant;

use App\Http\Frontend\Locales;
use App\Modules\Pendaftaran\Applicant\Contracts\StatusSchedule;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Tes\Enums\AssignmentStatus;
use App\Modules\Tes\Models\TestAssignment;
use App\Modules\Tes\Providers\TesServiceProvider;
use App\Platform\Modules\ModuleManager;
use App\Platform\Settings\Contracts\SchoolSettings;
use App\Support\Casts\Translations;
use Illuminate\Database\Eloquent\Relations\Relation;

/**
 * The applicant's test seat for the status page and the registration card (D-062, D-259), in the language of the
 * request. null while the module is off for the current school. While `tes.schedule_visible` is off, the answer holds
 * nothing of the seat, so a page cannot show it by mistake. Reads the seat each time and holds no state (Octane).
 */
final readonly class ApplicantSchedule implements StatusSchedule
{
    public function __construct(private ModuleManager $modules, private SchoolSettings $settings) {}

    public function forApplicant(Registration $registration): ?array
    {
        if (! $this->modules->isEnabled(TesServiceProvider::KEY)) {
            return null;
        }

        $answer = [
            'scheduled' => false,
            'visible' => $this->settings->get('tes.schedule_visible') === true,
            'date' => null,
            'dateLabel' => null,
            'time' => null,
            'room' => null,
            'location' => null,
            'status' => null,
            'statusLabel' => null,
            'instructions' => null,
        ];

        // A session or room that was deleted later still names where and when the seat is.
        $withDeleted = static fn (Relation $relation): Relation => $relation->withoutGlobalScopes();
        $seat = $answer['visible']
            ? TestAssignment::query()
                ->where('registration_id', $registration->id)
                ->with(['session' => $withDeleted, 'session.room' => $withDeleted])
                ->first()
            : null;

        if (! $seat instanceof TestAssignment) {
            return $answer;
        }

        $locale = Locales::current();
        $date = $seat->session->test_date;
        $state = $this->state($seat->status);
        /** @var array{id: string, en?: string|null, ar?: string|null}|null $instructions */
        $instructions = $this->settings->get('tes.instructions');

        return [
            ...$answer,
            'scheduled' => true,
            'date' => $date->toDateString(),
            'dateLabel' => $date->settings(['locale' => $locale])->translatedFormat($locale === 'ar' ? 'l، j F Y' : 'l, j F Y'),
            'time' => $this->clock($seat->session->starts_at, $locale).'–'.$this->clock($seat->session->ends_at, $locale),
            'room' => $seat->session->room->name,
            'location' => $seat->session->room->location,
            'status' => $state,
            'statusLabel' => (string) __('TesPendaftar.status.'.$state),
            'instructions' => Translations::in($instructions, $locale),
        ];
    }

    /** A seat that waits for its test day reads "scheduled" to applicants; the other states keep their own name. */
    private function state(AssignmentStatus $status): string
    {
        return $status === AssignmentStatus::Pending ? 'scheduled' : $status->value;
    }

    /** "08.00" in Indonesian, "08:00" in the other languages. */
    private function clock(string $time, string $locale): string
    {
        $clock = substr($time, 0, 5);

        return $locale === 'id' ? str_replace(':', '.', $clock) : $clock;
    }
}
