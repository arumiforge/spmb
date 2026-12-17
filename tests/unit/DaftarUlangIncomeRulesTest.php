<?php

declare(strict_types=1);

use CodeIgniter\Test\CIUnitTestCase;
use Modules\DaftarUlang\Services\IncomeRules;

/**
 * The income rule of the parent interview (D-126): a status that keeps known, no income, unknown and not
 * applicable apart; for "known" an amount in whole Rupiah or a band, never both; the other kind is cleared.
 *
 * @internal
 */
final class DaftarUlangIncomeRulesTest extends CIUnitTestCase
{
    private const BANDS = [3, 4];

    /**
     * @param array<string, string> $input
     *
     * @return array{data: array<string, mixed>, errors: array<string, string>}
     */
    private static function check(array $input, bool $finishing = false): array
    {
        return IncomeRules::check($input, $finishing, self::BANDS);
    }

    public function testEmptyIsFineInADraftButNotWhenFinishing(): void
    {
        $this->assertSame(['data' => ['income_status' => null, 'income_amount' => null, 'income_band_id' => null], 'errors' => []], self::check([]));
        $this->assertSame(['income_status' => 'Pilih keadaan penghasilan.'], self::check([], true)['errors']);
        $this->assertSame(['income_status' => 'Pilih keadaan penghasilan dari daftar.'], self::check(['income_status' => 'kaya'])['errors']);
    }

    public function testOtherStatusesClearAmountAndBand(): void
    {
        foreach (['no_income', 'unknown', 'not_applicable'] as $status) {
            $result = self::check(['income_status' => $status, 'income_amount' => '5000000', 'income_band_id' => '3'], true);
            $this->assertSame(['income_status' => $status, 'income_amount' => null, 'income_band_id' => null], $result['data'], $status);
            $this->assertSame([], $result['errors']);
        }
    }

    public function testKnownTakesTheChosenKindOnly(): void
    {
        $amount = self::check(['income_status' => 'known', 'income_mode' => 'amount', 'income_amount' => '2.500.000', 'income_band_id' => '3'], true);
        $this->assertSame(['income_status' => 'known', 'income_amount' => '2500000.00', 'income_band_id' => null], $amount['data']);

        $band = self::check(['income_status' => 'known', 'income_mode' => 'band', 'income_amount' => '2500000', 'income_band_id' => '4'], true);
        $this->assertSame(['income_status' => 'known', 'income_amount' => null, 'income_band_id' => 4], $band['data']);

        $only = self::check(['income_status' => 'known', 'income_band_id' => '3']);
        $this->assertSame(3, $only['data']['income_band_id']);

        $both = self::check(['income_status' => 'known', 'income_amount' => '2500000', 'income_band_id' => '3']);
        $this->assertSame(['income_amount' => 'Isi salah satu saja: jumlah per bulan atau rentang.'], $both['errors']);
        $this->assertNull($both['data']['income_amount']);
        $this->assertNull($both['data']['income_band_id']);
    }

    public function testKnownNeedsAValueWhenFinishing(): void
    {
        $this->assertSame([], self::check(['income_status' => 'known'])['errors']);
        $this->assertSame(['income_amount' => 'Isi penghasilan per bulan atau pilih rentangnya.'], self::check(['income_status' => 'known'], true)['errors']);
        $this->assertSame(['income_band_id' => 'Isi penghasilan per bulan atau pilih rentangnya.'], self::check(['income_status' => 'known', 'income_mode' => 'band'], true)['errors']);
    }

    public function testAmountsAndBandsAreChecked(): void
    {
        $cases = [
            'dua juta'      => 'Tulis penghasilan dengan angka saja, misalnya 2500000.',
            '2500000,50'    => 'Tulis penghasilan dengan angka saja, misalnya 2500000.',
            '-100'          => 'Tulis penghasilan dengan angka saja, misalnya 2500000.',
            '0'             => 'Jumlah penghasilan harus lebih dari 0. Jika tidak ada penghasilan, pilih "Tidak berpenghasilan".',
            '1000000000000' => 'Jumlah penghasilan terlalu besar. Periksa lagi angkanya.',
        ];

        foreach ($cases as $amount => $message) {
            $this->assertSame(['income_amount' => $message], self::check(['income_status' => 'known', 'income_amount' => (string) $amount])['errors'], (string) $amount);
        }

        $this->assertSame(['income_band_id' => 'Pilih rentang penghasilan dari daftar.'], self::check(['income_status' => 'known', 'income_mode' => 'band', 'income_band_id' => '9'])['errors']);
        $this->assertSame(['income_band_id' => 'Pilih rentang penghasilan dari daftar.'], self::check(['income_status' => 'known', 'income_mode' => 'band', 'income_band_id' => 'x'])['errors']);
    }

    public function testParseAmount(): void
    {
        $this->assertSame(2_500_000, IncomeRules::parseAmount('Rp 2.500.000'));
        $this->assertSame(2_500_000, IncomeRules::parseAmount('rp2500000'));
        $this->assertSame(750_000, IncomeRules::parseAmount(' 750 000 '));
        $this->assertNull(IncomeRules::parseAmount(''));
        $this->assertNull(IncomeRules::parseAmount('2,5 juta'));
    }
}
