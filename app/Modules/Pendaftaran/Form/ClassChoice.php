<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Form;

use App\Modules\Pendaftaran\Enums\RegistrationMethod;
use App\Modules\Pendaftaran\Quota\ClassQuota;
use App\Modules\Pengaturan\Enums\WaveStatus;
use App\Modules\Pengaturan\Forms\StandardFlow;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\ClassType;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Modules\Pengaturan\Support\SchoolTime;
use App\Platform\Settings\Contracts\SchoolSettings;
use Carbon\CarbonInterface;

/**
 * The first question of the public form (D-115, D-119, D-121): the active classes of the current academic year, the
 * wave that is open now (RegistrationWave::status(); times shown in the school's time zone), the method question when
 * `registration.method_question` is on, and the stages of the `applicant` flow for the stepper. Only open waves count
 * here; the other closing rules (online switch, plan, quotas, number sequence; D-243) are
 * App\Modules\Pendaftaran\Availability, wired in by the submit stage.
 *
 * Each class says whether its quota is reached this year (`full`, ClassQuota, D-255): the public form shows it as
 * "Penuh" and does not let it be chosen; staff screens may still choose it (D-047).
 */
final readonly class ClassChoice
{
    public function __construct(
        private SchoolSettings $settings,
        private SchoolTime $time,
        private ClassQuota $quota,
    ) {}

    public function academicYear(): ?AcademicYear
    {
        return AcademicYear::current();
    }

    /** The first active wave of the current academic year that is open now. */
    public function openWave(?CarbonInterface $now = null): ?RegistrationWave
    {
        foreach ($this->waves() as $wave) {
            if ($wave->status($now) === WaveStatus::Open) {
                return $wave;
            }
        }

        return null;
    }

    /**
     * Active waves of the current academic year, in order.
     *
     * @return list<RegistrationWave>
     */
    public function waves(): array
    {
        $year = $this->academicYear();

        if (! $year instanceof AcademicYear) {
            return [];
        }

        return array_values(RegistrationWave::query()->where('academic_year_id', $year->id)->active()->ordered()->get()->all());
    }

    /**
     * Classes an applicant may choose.
     *
     * @return list<ClassType>
     */
    public function classes(): array
    {
        return array_values(ClassType::query()->active()->ordered()->get()->all());
    }

    public function findClass(int $id): ?ClassType
    {
        return ClassType::query()->active()->whereKey($id)->first();
    }

    /**
     * Ids of the classes whose quota is reached in the current academic year (D-255).
     *
     * @return list<int>
     */
    public function fullClassIds(): array
    {
        $year = $this->academicYear();

        return $year instanceof AcademicYear ? $this->quota->fullClassIds($year) : [];
    }

    /** Whether the form asks "Mandiri or Dibantu" (D-119). */
    public function asksMethod(): bool
    {
        return $this->settings->get('registration.method_question', true) !== false;
    }

    /**
     * Enabled stages of the applicant flow, for the stepper.
     *
     * @return list<array{key: string, label: string}>
     */
    public function stages(string $locale): array
    {
        $stages = [];

        foreach (StandardFlow::current(StandardFlow::APPLICANT)['stages'] as $stage) {
            if ($stage['enabled']) {
                $stages[] = ['key' => $stage['key'], 'label' => trans('Pendaftaran.stages.'.$stage['key'], [], $locale)];
            }
        }

        return $stages;
    }

    /**
     * The class choice for the page, texts in `$locale`.
     *
     * @return array<string, mixed>
     */
    public function toProps(string $locale, ?CarbonInterface $now = null): array
    {
        $year = $this->academicYear();
        $open = $this->openWave($now);
        $full = $year instanceof AcademicYear ? $this->quota->fullClassIds($year) : [];

        return [
            'open' => $open instanceof RegistrationWave,
            'academic_year' => $year instanceof AcademicYear ? ['id' => $year->id, 'name' => $year->name] : null,
            'wave' => $open instanceof RegistrationWave ? $this->waveProps($open, $locale, $now) : null,
            'waves' => array_map(fn (RegistrationWave $wave): array => $this->waveProps($wave, $locale, $now), $this->waves()),
            'classes' => array_map(static fn (ClassType $class): array => [
                'id' => $class->id,
                'code' => $class->code,
                'name' => ApplicantForm::translated($locale, $class->name, $class->name_en, $class->name_ar),
                'description' => $class->description === null ? null : ApplicantForm::translated($locale, $class->description, $class->description_en, $class->description_ar),
                'full' => in_array($class->id, $full, true),
            ], $this->classes()),
            'method_question' => $this->asksMethod(),
            'methods' => array_map(static fn (RegistrationMethod $method): array => [
                'value' => $method->value,
                'label' => trans('Pendaftaran.methods.'.$method->value.'.label', [], $locale),
                'help' => trans('Pendaftaran.methods.'.$method->value.'.help', [], $locale),
            ], RegistrationMethod::cases()),
            'stages' => $this->stages($locale),
            'timezone' => $this->time->zone(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function waveProps(RegistrationWave $wave, string $locale, ?CarbonInterface $now): array
    {
        $status = $wave->status($now);

        return [
            'id' => $wave->id,
            'number' => $wave->number,
            'name' => ApplicantForm::translated($locale, $wave->name, $wave->name_en, $wave->name_ar),
            'status' => $status->value,
            'status_label' => trans('Pendaftaran.wave_status.'.$status->value, [], $locale),
            'opens_at' => $this->time->local($wave->opens_at, SchoolTime::TEXT_FORMAT),
            'closes_at' => $this->time->local($wave->closes_at, SchoolTime::TEXT_FORMAT),
        ];
    }
}
