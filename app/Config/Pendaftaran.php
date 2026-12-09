<?php

declare(strict_types=1);

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Registration defaults (module Pendaftaran). Real values live in the settings
 * table: setting('Pendaftaran.<property>'), edited at /admin/pengaturan/pendaftaran.
 * Nothing school-specific is hard-coded; see docs/phase-2-plan.md.
 */
class Pendaftaran extends BaseConfig
{
    /**
     * Academic year of installations before the academic_years table (stage 3). Only the migration
     * that creates the table reads it; since then the table is the source of truth
     * (Pengaturan → Tahun Ajaran) and this setting is no longer read or written.
     */
    public string $academicYear = '2027/2028';

    /**
     * Registration number format (FR-REG-03, D-117). Tokens: {YEAR} first year
     * of the academic year (2027), {YY} its last two digits, {G} the initial
     * wave number, {K} the initial class code, {NNN} or {0000} the sequence
     * zero-padded to the number of letters/zeros, {ACAK} or {ACAK:n} random
     * characters. The first client uses {YY}{G}{K}{NNN} (2711001), set in
     * Pengaturan; the default stays generic (white label).
     */
    public string $numberFormat = 'PMB-{YEAR}-{0000}';

    /**
     * When the sequence starts again from 1: 'year' (each academic year, default)
     * or 'never' (one sequence forever). Pending the school's answer.
     */
    public string $numberScope = 'year';

    /**
     * Master switch for the public online form; waves still decide the dates.
     */
    public bool $onlineOpen = true;

    /**
     * How each form field is asked (D-037, D-120): field => required | optional | staff | hidden,
     * keys from Modules\Pendaftaran\Libraries\FormFields. Empty: the registry defaults (or the
     * older lists below, while an installation still has only those saved).
     *
     * @var array<string, string>
     */
    public array $formFields = [];

    /**
     * Older lists of required, hidden and staff-only fields (before stage 4). Read only to carry
     * over an installation's choices until the settings page is saved again (FormFields::savedMap).
     *
     * @var list<string>
     */
    public array $requiredFields = ['nisn'];

    /**
     * @var list<string>
     */
    public array $hiddenFields = [];

    /**
     * @var list<string>
     */
    public array $staffOnlyFields = [];

    /**
     * Dropdown list for parent/guardian occupation (Dapodik categories). No longer on
     * the settings page (D-126): the stage 3 migration copied it into the interview
     * lists, edited with the re-registration interview (overhaul stage 15).
     *
     * @var list<string>
     */
    public array $occupationOptions = [
        'Tidak bekerja', 'Nelayan', 'Petani', 'Peternak', 'PNS/TNI/Polri', 'Karyawan Swasta',
        'Pedagang Kecil', 'Pedagang Besar', 'Wiraswasta', 'Wirausaha', 'Buruh', 'Pensiunan',
        'Tenaga Kerja Indonesia', 'Karyawan BUMN', 'Sudah Meninggal', 'Lainnya',
    ];

    /**
     * Dropdown list for parent/guardian monthly income (Dapodik ranges); Statistik still
     * orders income groups by it. Not on the settings page any more (D-126).
     *
     * @var list<string>
     */
    public array $incomeOptions = [
        'Tidak berpenghasilan', 'Kurang dari Rp500.000', 'Rp500.000 – Rp999.999', 'Rp1.000.000 – Rp1.999.999',
        'Rp2.000.000 – Rp4.999.999', 'Rp5.000.000 – Rp20.000.000', 'Lebih dari Rp20.000.000',
    ];

    /**
     * Public status check (D-008): attempts per IP per minute, and minutes an
     * applicant stays signed in to their own data after a successful check.
     */
    public int $statusCheckAttempts = 5;

    public int $applicantSessionMinutes = 30;
}
