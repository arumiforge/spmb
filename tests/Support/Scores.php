<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Tes\Enums\AssignmentStatus;
use App\Modules\Tes\Models\TestComponent;
use App\Modules\Tes\Models\TestResult;
use App\Modules\Tes\Models\TestSession;
use App\Modules\Tes\Scores\ScoreEntry;
use App\Modules\Tes\Seats\SeatService;
use App\Platform\Audit\AuditEvent;
use App\Platform\Audit\Models\AuditLog;
use Closure;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Test scores in the current school for tests (R15b): applicants seated in a session of today, components of their
 * year and values entered through the real services. All values are fictional.
 */
final class Scores
{
    /**
     * A session of today with applicants recorded as `$status` (null leaves the seat pending).
     *
     * @return array{0: TestSession, 1: list<Registration>}
     */
    public static function session(int $applicants, int $by, ?AssignmentStatus $status = AssignmentStatus::Present): array
    {
        $first = Applicants::registration();
        $list = [$first];

        for ($i = 1; $i < $applicants; $i++) {
            $list[] = Applicants::registration([], [], $first->wave, $first->classType);
        }

        $session = TestSession::factory()->forYearOf($first->wave)->on(today()->toDateString())->create();
        $seats = resolve(SeatService::class);

        foreach ($list as $registration) {
            $seats->place($registration, $session, null);

            if ($status instanceof AssignmentStatus) {
                $seats->record($registration, $status, $by, $session);
            }
        }

        return [$session, $list];
    }

    /** A number component of the session's year. */
    public static function component(TestSession $session, string $name, ?string $weight = null): TestComponent
    {
        return TestComponent::factory()->forYear($session->academic_year_id)->weight($weight)->create(['name' => $name]);
    }

    public static function gradeComponent(TestSession $session, string $name, string ...$options): TestComponent
    {
        return TestComponent::factory()->forYear($session->academic_year_id)->grade(...$options)->create(['name' => $name]);
    }

    /**
     * Enters draft values through ScoreEntry.
     *
     * @param  array<int, string>  $values  component id => typed value
     */
    public static function enter(TestSession $session, Registration $registration, array $values, int $by, ?string $note = null): void
    {
        resolve(ScoreEntry::class)->save($session, [
            $registration->id => ['values' => $values] + ($note === null ? [] : ['note' => $note]),
        ], $by);
    }

    public static function result(Registration $registration, TestComponent $component): ?TestResult
    {
        return TestResult::query()->where('registration_id', $registration->id)->where('component_id', $component->id)->first();
    }

    /**
     * @return array<string, string> the first message per field
     */
    public static function errors(Closure $action): array
    {
        try {
            $action();
        } catch (ValidationException $exception) {
            return array_map(static fn (array $messages): string => (string) ($messages[0] ?? ''), $exception->errors());
        }

        throw new RuntimeException('Expected the change to be refused.');
    }

    /**
     * @return list<AuditLog> the applicant's score events, oldest first
     */
    public static function events(Registration $registration): array
    {
        return array_values(AuditLog::query()
            ->where('auditable_id', (string) $registration->id)
            ->whereIn('event', [AuditEvent::ScoreEntered, AuditEvent::ScoreApproved, AuditEvent::ScoreReopened])
            ->orderBy('id')
            ->get()
            ->all());
    }
}
