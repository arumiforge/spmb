<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Numbering;

use App\Modules\Pendaftaran\Models\RegistrationCounter;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\ClassType;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Modules\Pengaturan\Support\NumberPattern;
use App\Platform\Settings\Contracts\SchoolSettings;
use Illuminate\Database\ConnectionInterface;
use LogicException;
use Override;

/**
 * Numbers from the school's pattern `registration.number.format` (D-226, App\Modules\Pengaturan\Support\NumberPattern)
 * with one counter per scope (`registration.number.scope`: `academic_year` → `year:<id>`, `all` → `all`, D-144).
 *
 * The counter row is created with `INSERT … ON CONFLICT DO NOTHING` and incremented after `SELECT … FOR UPDATE` in the
 * caller's transaction (D-242): concurrent submits wait for each other, numbers are unique and gap-free, and a
 * rolled-back registration gives its number back. `registrations.registration_number` is unique as a last guard.
 *
 * Stateless apart from the settings it reads per call (Octane-safe).
 */
final readonly class PatternNumberStrategy implements RegistrationNumberStrategy
{
    public const string DEFAULT_FORMAT = 'PMB-{YEAR}-{0000}';

    public function __construct(private SchoolSettings $settings) {}

    #[Override]
    public function allocate(RegistrationWave $wave, ClassType $classType): NumberAllocation
    {
        $connection = $this->connection();

        if ($connection->transactionLevel() === 0) {
            throw new LogicException('Registration numbers are issued only inside the submit transaction.');
        }

        $year = $wave->academicYear;
        $format = $this->format();
        $scope = $this->scope($year);
        $maximum = $this->maximum($format);

        RegistrationCounter::query()->insertOrIgnore(['scope' => $scope, 'last_number' => 0, 'updated_at' => now()]);

        /** @var RegistrationCounter $counter */
        $counter = RegistrationCounter::query()->whereKey($scope)->lockForUpdate()->firstOrFail();
        $next = $counter->last_number + 1;

        if ($next > $maximum) {
            throw new RegistrationNumbersExhausted($scope, $maximum);
        }

        $counter->last_number = $next;
        $counter->save();

        return new NumberAllocation(
            number: NumberPattern::format($format, $year->startYear(), $wave->number, $classType->code, $next),
            counter: $next,
            scope: $scope,
            waveNumber: $wave->number,
            classCode: $classType->code,
        );
    }

    #[Override]
    public function hasNext(AcademicYear $year): bool
    {
        $last = RegistrationCounter::query()->whereKey($this->scope($year))->value('last_number');

        return (is_numeric($last) ? (int) $last : 0) < $this->maximum($this->format());
    }

    /** The counter scope of the year under the school's setting. */
    public function scope(AcademicYear $year): string
    {
        return $this->settings->get('registration.number.scope') === 'all'
            ? RegistrationCounter::ALL_SCOPE
            : RegistrationCounter::yearScope($year->id);
    }

    /** The largest counter value the pattern can print (`{0000}` → 9999). */
    public function maximum(string $format): int
    {
        return preg_match('/\{(0+|N+)\}/', $format, $match) === 1 ? 10 ** strlen($match[1]) - 1 : 0;
    }

    /** The school's pattern; the catalogue default when the stored one is not valid. */
    private function format(): string
    {
        $format = $this->settings->get('registration.number.format');

        return is_string($format) && NumberPattern::isValid($format) ? $format : self::DEFAULT_FORMAT;
    }

    private function connection(): ConnectionInterface
    {
        return RegistrationCounter::query()->getConnection();
    }
}
