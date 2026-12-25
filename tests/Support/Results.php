<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pengaturan\Forms\StandardFlow;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\Flow;
use App\Modules\Pengumuman\Models\AdmissionResult;
use App\Modules\Pengumuman\Models\Announcement;
use App\Modules\Pengumuman\Models\ResultOutcome;
use App\Modules\Pengumuman\Results\Decision;
use App\Platform\Audit\AuditEvent;
use App\Platform\Audit\Models\AuditLog;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Announcements and selection results in the current school for tests (R17). All values are fictional.
 */
final class Results
{
    /**
     * Applicants of one wave, class and year.
     *
     * @return list<Registration>
     */
    public static function applicants(int $count): array
    {
        $first = Applicants::registration();
        $list = [$first];

        for ($i = 1; $i < $count; $i++) {
            $list[] = Applicants::registration([], [], $first->wave, $first->classType);
        }

        return $list;
    }

    public static function year(Registration $registration): AcademicYear
    {
        return AcademicYear::query()->whereKey($registration->academic_year_id)->sole();
    }

    /** The rows every school database gets from its migration; test schools start with empty tables. */
    public static function outcomes(): void
    {
        foreach ([['diterima', 'Diterima', true], ['cadangan', 'Cadangan', false], ['tidak_diterima', 'Belum diterima', false]] as $i => [$code, $label, $placed]) {
            ResultOutcome::factory()->create(['code' => $code, 'label' => ['id' => $label], 'is_placed' => $placed, 'sort_order' => ($i + 1) * 10]);
        }
    }

    public static function outcome(string $code): ResultOutcome
    {
        return ResultOutcome::query()->where('code', $code)->sole();
    }

    public static function decision(string $code = 'diterima', ?int $classTypeId = null, ?string $note = null): Decision
    {
        return new Decision(self::outcome($code)->id, $classTypeId, $note);
    }

    /** A published result of the applicant in a public result announcement. */
    public static function published(Registration $registration, ?Announcement $announcement = null): AdmissionResult
    {
        $announcement ??= Announcement::factory()->forYear($registration->academic_year_id)->result()->live()->create();

        return AdmissionResult::factory()->accepted($registration)->published($announcement)->create();
    }

    public static function of(Registration $registration): ?AdmissionResult
    {
        return AdmissionResult::query()->where('registration_id', $registration->id)->first();
    }

    /** The school shows announced scores next to a result (`announcement.show_scores`, D-273). */
    public static function showScores(bool $show = true): void
    {
        $stages = array_map(static function (array $stage) use ($show): array {
            if ($stage['key'] === 'announcement') {
                $stage['options']['show_scores'] = $show;
            }

            return $stage;
        }, StandardFlow::definition()['stages']);

        Flow::query()->updateOrCreate(['key' => StandardFlow::APPLICANT], ['definition' => ['stages' => $stages]]);
    }

    /**
     * First message by field of a refused action.
     *
     * @return array<string, string>
     */
    public static function errors(Closure $action): array
    {
        try {
            $action();
        } catch (ValidationException $e) {
            return array_map(static fn (array $messages): string => (string) $messages[0], $e->errors());
        }

        throw new RuntimeException('The action was not refused.');
    }

    /**
     * Audit events of a row, oldest first.
     *
     * @return list<AuditEvent>
     */
    public static function events(Model $model): array
    {
        return array_values(AuditLog::query()->where('auditable_type', $model->getMorphClass())->where('auditable_id', $model->getKey())
            ->orderBy('id')->get()->map(static fn (AuditLog $log): AuditEvent => $log->event)->all());
    }
}
