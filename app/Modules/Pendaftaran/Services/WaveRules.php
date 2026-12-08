<?php

declare(strict_types=1);

namespace Modules\Pendaftaran\Services;

use Modules\Pendaftaran\Models\RegistrationWaveModel;

/**
 * Checks a wave before it is saved (D-121): a number 1–9 that no other wave of the year uses (the {G}
 * token), a closing time after the opening time, no overlap with another wave of the same year
 * (inactive waves count too), and later dates that make sense. Returns Indonesian messages per field.
 */
class WaveRules
{
    public function __construct(private ?RegistrationWaveModel $waves = null)
    {
        $this->waves ??= model(RegistrationWaveModel::class, false);
    }

    /**
     * @param array<string, mixed> $wave Columns of registration_waves (academic_year_id, number, opens_at, closes_at, …)
     *
     * @return array<string, string> field → message; empty when the wave may be saved
     */
    public function check(array $wave, ?int $exceptId = null): array
    {
        $errors = [];
        $yearId = (int) ($wave['academic_year_id'] ?? 0);
        $number = (int) ($wave['number'] ?? 0);
        $opens  = (string) ($wave['opens_at'] ?? '');
        $closes = (string) ($wave['closes_at'] ?? '');

        if ($number < 1 || $number > 9) {
            $errors['number'] = lang('Pendaftaran.waveRules.number');
        } elseif ($yearId > 0 && $this->waves->numberTaken($yearId, $number, $exceptId)) {
            $errors['number'] = lang('Pendaftaran.waveRules.numberTaken', [$number]);
        }

        if (! self::isDateTime($opens)) {
            $errors['opens_at'] = lang('Pendaftaran.waveRules.time');
        }

        if (! self::isDateTime($closes)) {
            $errors['closes_at'] = lang('Pendaftaran.waveRules.time');
        } elseif (self::isDateTime($opens) && $closes <= $opens) {
            $errors['closes_at'] = lang('Pendaftaran.waveRules.closesAfterOpens');
        }

        if (! isset($errors['opens_at']) && ! isset($errors['closes_at']) && $yearId > 0) {
            $other = $this->waves->overlapping($yearId, $opens, $closes, $exceptId);

            if ($other !== null) {
                $errors['opens_at'] = lang('Pendaftaran.waveRules.overlap', [$other['name']]);
            }
        }

        $starts = (string) ($wave['reregistration_starts_at'] ?? '');
        $ends   = (string) ($wave['reregistration_ends_at'] ?? '');

        if ($starts !== '' && $ends !== '' && $ends < $starts) {
            $errors['reregistration_ends_at'] = lang('Pendaftaran.waveRules.reregistrationOrder');
        }

        $mode = (string) ($wave['quota_mode'] ?? 'none');

        if (! in_array($mode, RegistrationWaveModel::QUOTA_MODES, true)) {
            $errors['quota_mode'] = lang('Pendaftaran.waveRules.quotaMode');
        }

        return $errors;
    }

    private static function isDateTime(string $value): bool
    {
        return preg_match('/\A\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}\z/', $value) === 1
            && strtotime($value) !== false;
    }
}
