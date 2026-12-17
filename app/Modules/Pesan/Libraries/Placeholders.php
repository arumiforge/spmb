<?php

declare(strict_types=1);

namespace Modules\Pesan\Libraries;

/**
 * The only placeholders a WhatsApp template may use (D-158). The list is closed: income, occupation, interview,
 * payment amounts and other D-126 data are not in it and can never be added through the screens, and render()
 * only fills keys from this list. Shared interface of overhaul stage 14 (coordinator).
 */
final class Placeholders
{
    /**
     * Placeholder => Indonesian label for the template screen.
     *
     * @var array<string, string>
     */
    public const KEYS = [
        'nama'         => 'Nama calon murid',
        'nomor'        => 'Nomor pendaftaran',
        'sekolah'      => 'Nama sekolah',
        'kelas'        => 'Kelas yang dipilih',
        'gelombang'    => 'Gelombang pendaftaran',
        'tahun_ajaran' => 'Tahun ajaran',
        'tautan_cek'   => 'Alamat halaman Cek Status',
        'jadwal_tes'   => 'Jadwal tes (jika sudah ada)',
        'hasil'        => 'Hasil seleksi (jika sudah terbit)',
    ];

    /**
     * Placeholders used in a body, in order of first use: ['nama', 'nomor'].
     *
     * @return list<string>
     */
    public static function used(string $body): array
    {
        preg_match_all('/\{([a-z_]+)\}/', $body, $m);

        return array_values(array_unique($m[1]));
    }

    /**
     * Placeholders in the body that are not allowed (unknown or D-126 data).
     *
     * @return list<string>
     */
    public static function unknown(string $body): array
    {
        return array_values(array_filter(self::used($body), static fn (string $key): bool => ! array_key_exists($key, self::KEYS)));
    }

    /**
     * Only the allowed keys of $values, as strings.
     *
     * @param array<string, mixed> $values
     *
     * @return array<string, string>
     */
    public static function filter(array $values): array
    {
        $out = [];

        foreach (self::KEYS as $key => $_) {
            if (array_key_exists($key, $values) && $values[$key] !== null) {
                $out[$key] = trim((string) $values[$key]);
            }
        }

        return $out;
    }

    /**
     * The body with every allowed placeholder replaced; missing values become "-", unknown placeholders stay
     * as written (the template screen refuses them, so they only appear in old data).
     *
     * @param array<string, mixed> $values
     */
    public static function render(string $body, array $values): string
    {
        $values = self::filter($values);

        return (string) preg_replace_callback('/\{([a-z_]+)\}/', static function (array $m) use ($values): string {
            if (! array_key_exists($m[1], self::KEYS)) {
                return $m[0];
            }

            $value = $values[$m[1]] ?? '';

            return $value === '' ? '-' : $value;
        }, $body);
    }
}
