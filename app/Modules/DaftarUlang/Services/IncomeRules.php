<?php

declare(strict_types=1);

namespace Modules\DaftarUlang\Services;

use Modules\DaftarUlang\Models\InterviewGuardianModel;

/**
 * The income part of one guardian's interview answers (D-126): a status that keeps known, no income, unknown and
 * not applicable apart, and for "known" either a monthly amount in whole Rupiah or a band, never both. A value of
 * the other kind is cleared, never stored; a value for a status other than "known" is cleared too. The React tab
 * applies the same rules (Pages/wawancara/income.ts).
 *
 * Input keys: income_status, income_mode (amount | band | ''), income_amount, income_band_id. A draft may leave
 * everything empty; finishing needs a status, and for "known" an amount or a band.
 */
final class IncomeRules
{
    /**
     * Largest monthly amount accepted (DECIMAL(14,2) holds far more; anything above is a typing mistake).
     */
    public const AMOUNT_MAX = 999_999_999_999;

    /**
     * @param array<string, mixed> $input   one guardian's posted fields
     * @param list<int>            $bandIds bands that may be chosen
     *
     * @return array{data: array{income_status: string|null, income_amount: string|null, income_band_id: int|null}, errors: array<string, string>} income_status null = not chosen yet (draft)
     */
    public static function check(array $input, bool $finishing, array $bandIds): array
    {
        $status = self::text($input['income_status'] ?? '');
        $mode   = self::text($input['income_mode'] ?? '');
        $amount = self::text($input['income_amount'] ?? '');
        $band   = self::text($input['income_band_id'] ?? '');
        $data   = ['income_status' => null, 'income_amount' => null, 'income_band_id' => null];
        $errors = [];

        if ($status === '') {
            if ($finishing) {
                $errors['income_status'] = lang('Wawancara.error.statusRequired');
            }

            return ['data' => $data, 'errors' => $errors];
        }

        if (! in_array($status, InterviewGuardianModel::INCOME_STATUSES, true)) {
            return ['data' => $data, 'errors' => ['income_status' => lang('Wawancara.error.statusInvalid')]];
        }

        $data['income_status'] = $status;

        if ($status !== 'known') {
            return ['data' => $data, 'errors' => []]; // amount and band are cleared
        }

        // Which kind is meant: the explicit mode, else the only one filled in. Both without a mode is refused.
        if ($mode === 'amount') {
            $band = '';
        } elseif ($mode === 'band') {
            $amount = '';
        } elseif ($amount !== '' && $band !== '') {
            return ['data' => $data, 'errors' => ['income_amount' => lang('Wawancara.error.onlyOne')]];
        }

        if ($amount !== '') {
            $parsed = self::parseAmount($amount);

            if ($parsed === null) {
                $errors['income_amount'] = lang('Wawancara.error.amountInvalid');
            } elseif ($parsed > self::AMOUNT_MAX) {
                $errors['income_amount'] = lang('Wawancara.error.amountTooHigh');
            } elseif ($parsed === 0) {
                $errors['income_amount'] = lang('Wawancara.error.amountZero');
            } else {
                $data['income_amount'] = $parsed . '.00';
            }
        } elseif ($band !== '') {
            if (! ctype_digit($band) || ! in_array((int) $band, $bandIds, true)) {
                $errors['income_band_id'] = lang('Wawancara.error.bandInvalid');
            } else {
                $data['income_band_id'] = (int) $band;
            }
        } elseif ($finishing) {
            $errors[$mode === 'band' ? 'income_band_id' : 'income_amount'] = lang('Wawancara.error.amountOrBand');
        }

        return ['data' => $data, 'errors' => $errors];
    }

    /**
     * Whole Rupiah from what staff type: "2500000", "2.500.000", "Rp 2.500.000" → 2500000; null when it is not a
     * plain amount (letters, a decimal comma, a minus sign).
     */
    public static function parseAmount(string $value): ?int
    {
        $plain = preg_replace('/^rp\.?/i', '', trim($value)) ?? '';
        $plain = str_replace([' ', '.'], '', $plain);

        if ($plain === '' || ! ctype_digit($plain) || strlen($plain) > 15) {
            return null;
        }

        return (int) $plain;
    }

    private static function text(mixed $value): string
    {
        return is_scalar($value) ? trim((string) $value) : '';
    }
}
