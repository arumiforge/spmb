<?php

declare(strict_types=1);

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Announcements and admission results (module Pengumuman, overhaul stage 13, D-124, D-156). Real values:
 * setting('Pengumuman.<property>'), edited in Pengaturan → Hasil Seleksi (pengumuman.setujui).
 */
class Pengumuman extends BaseConfig
{
    /**
     * Outcome codes with the label shown to staff and applicants (white label: the school renames them).
     * Codes are stored in admission_results.outcome; a code in use cannot be removed.
     *
     * @var array<string, string>
     */
    public array $outcomes = [
        'diterima'       => 'Diterima',
        'cadangan'       => 'Cadangan',
        'tidak_diterima' => 'Belum diterima',
    ];

    /**
     * Outcome codes that place the child in a class (class_type_id required).
     *
     * @var list<string>
     */
    public array $placedOutcomes = ['diterima'];

    /**
     * Shown under every published result on the status page.
     */
    public string $resultNote = 'Simpan halaman ini. Informasi daftar ulang akan diumumkan oleh panitia.';
}
