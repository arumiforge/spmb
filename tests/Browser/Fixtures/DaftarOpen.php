<?php

declare(strict_types=1);

namespace Tests\Browser\Fixtures;

use App\Central\Models\School;
use App\Console\Commands\Testing\BrowserFixture;
use App\Modules\Pendaftaran\Availability\RegistrationAvailability;
use App\Modules\Pendaftaran\Enums\RegistrationMethod;
use App\Modules\Pendaftaran\Form\ApplicantForm;
use App\Modules\Pendaftaran\Form\ClassChoice;
use App\Modules\Pengaturan\Enums\QuotaMode;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\ClassStatement;
use App\Modules\Pengaturan\Models\ClassType;
use App\Modules\Pengaturan\Models\DocumentType;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Modules\Pengaturan\Support\SchoolTime;
use App\Platform\Settings\Contracts\SchoolSettings;
use Illuminate\Support\Facades\Cache;
use RuntimeException;

/**
 * TESTING ONLY: opens online registration in the school (`--school`) today: `registration.online_open` on,
 * `registration.turnstile` off, a current academic year (created for the coming school year when the preset has none,
 * like `umum`) and an active wave of it that is open now in the school's time zone and has no quota (an extra wave is
 * added when none is open; existing waves are left as they are). Idempotent; a lock per school keeps parallel workers
 * from adding two waves. Data (optional): `languages` — the school's public languages (e.g. ["id", "en", "ar"]).
 *
 * Returns what the registration specs need: the year and wave, the offered classes, the statements per class, the
 * documents asked from a self-registering applicant, whether the method question is asked, and the number format with
 * a regular expression that matches numbers of this year (`{G}`, `{K}` and the counter as digits).
 */
final class DaftarOpen implements BrowserFixture
{
    public function __invoke(array $data): array
    {
        $school = School::current() ?? throw new RuntimeException('daftar-open runs inside a school (--school).');
        $settings = resolve(SchoolSettings::class);

        $settings->set('registration.online_open', true);
        $settings->set('registration.turnstile', false);

        if (isset($data['languages']) && is_array($data['languages'])) {
            $settings->set('school.languages', array_values(array_filter($data['languages'], is_string(...))));
        }

        $wave = Cache::lock('browser-fixture:daftar-open', 60)->block(55, fn (): RegistrationWave => $this->openWave());

        $result = resolve(RegistrationAvailability::class)->check();

        if (! $result->open) {
            throw new RuntimeException('Registration is still closed: '.($result->reason->value ?? 'unknown').'.');
        }

        $year = $wave->academicYear;
        $choice = resolve(ClassChoice::class);
        $form = ApplicantForm::current();
        $format = $settings->get('registration.number.format');
        $format = is_string($format) ? $format : '';

        return [
            'slug' => $school->slug,
            'academicYear' => ['code' => $year->code, 'startYear' => $year->startYear()],
            'wave' => ['number' => $wave->number, 'name' => $wave->name],
            'methodQuestion' => $choice->asksMethod(),
            'classes' => array_map(fn (ClassType $class): array => [
                'code' => $class->code,
                'name' => $class->name,
                'statements' => array_map(static fn (ClassStatement $statement): array => [
                    'code' => $statement->code,
                    'required' => $statement->is_required,
                ], $form->statements($class->id)),
            ], $choice->classes()),
            'steps' => $form->stepKeys(),
            'documents' => array_map(static fn (DocumentType $type): array => [
                'code' => $type->code,
                'extensions' => explode(',', $type->extensions),
                'required' => $type->is_required,
            ], array_values(array_filter(
                $form->documentTypes(RegistrationMethod::Mandiri),
                static fn (DocumentType $type): bool => $type->in_form,
            ))),
            'numberFormat' => $format,
            'numberRegex' => self::numberRegex($format, $year->startYear()),
            'timezone' => resolve(SchoolTime::class)->zone(),
        ];
    }

    private function openWave(): RegistrationWave
    {
        $availability = resolve(RegistrationAvailability::class)->check();

        if ($availability->open && $availability->wave instanceof RegistrationWave) {
            return $availability->wave;
        }

        $year = AcademicYear::current() ?? $this->comingYear();
        $number = (int) $year->waves()->max('number') + 1;

        if ($number > 9) {
            throw new RuntimeException("Academic year {$year->code} has no free wave number left.");
        }

        return RegistrationWave::factory()->for($year, 'academicYear')->number($number)->create([
            'opens_at' => now()->subDay()->startOfMinute(),
            'closes_at' => now()->addMonth()->startOfMinute(),
            'quota' => null,
            'quota_mode' => QuotaMode::None,
            'is_active' => true,
        ]);
    }

    /** The school year that starts next July (made current); an existing row with that code is made current. */
    private function comingYear(): AcademicYear
    {
        $start = now()->addMonths(6)->year;
        $existing = AcademicYear::query()->where('code', sprintf('%d/%d', $start, $start + 1))->first();

        if ($existing instanceof AcademicYear) {
            $existing->update(['is_current' => true]);

            return $existing;
        }

        return AcademicYear::factory()->forStartYear($start)->current()->create();
    }

    /**
     * `{YEAR}` and `{YY}` of the year as text; `{G}`, `{K}` one digit; the counter its width in digits. Usable as a
     * JavaScript `RegExp` source (with or without the `u` flag): only characters special in a pattern are escaped.
     */
    public static function numberRegex(string $format, int $startYear): string
    {
        $regex = preg_replace_callback(
            '/\{([^{}]*)\}|[^{}]+/u',
            static function (array $match) use ($startYear): string {
                $inner = $match[1] ?? null;

                return match (true) {
                    $inner === null || $inner === '' => self::quote($match[0]),
                    $inner === 'YEAR' => (string) $startYear,
                    $inner === 'YY' => substr((string) $startYear, -2),
                    $inner === 'G', $inner === 'K' => '\d',
                    preg_match('/\A(0+|N+)\z/', $inner) === 1 => '\d{'.strlen($inner).'}',
                    default => self::quote($match[0]),
                };
            },
            $format,
        );

        return '^'.$regex.'$';
    }

    private static function quote(string $text): string
    {
        return (string) preg_replace('~[.*+?^${}()|[\]\\\\/]~', '\\\\$0', $text);
    }
}
