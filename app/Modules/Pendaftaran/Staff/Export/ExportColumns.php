<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Staff\Export;

use App\Modules\Pendaftaran\Models\Registration;
use Closure;

/**
 * The column whitelist of the Data Pendaftar export (D-252). Only the columns listed here ever reach the file. Left
 * out on purpose: NIK and KK numbers (only NISN is allowed), the private link, notes, custom form answers, address,
 * family data, and everything of the interview: occupation, education, income and dependants (D-126, D-161). A new
 * column needs a decision first.
 */
final class ExportColumns
{
    /**
     * Header (Indonesian, shown to staff) and the value of each column, in file order. Times in the school's zone.
     *
     * @return array<string, Closure(Registration): (string|int|null)>
     */
    public static function all(string $zone = 'Asia/Jakarta'): array
    {
        return [
            'Tahun ajaran' => static fn (Registration $r): string => $r->academicYear->name,
            'Nomor pendaftaran' => static fn (Registration $r): string => $r->registration_number,
            'Nama lengkap' => static fn (Registration $r): string => $r->student->full_name,
            'Jenis kelamin' => static fn (Registration $r): string => $r->student->gender->label(),
            'Tempat lahir' => static fn (Registration $r): string => $r->student->birth_place,
            'Tanggal lahir' => static fn (Registration $r): string => $r->student->birth_date->format('Y-m-d'),
            'NISN' => static fn (Registration $r): ?string => $r->student->nisn,
            'Gelombang' => static fn (Registration $r): string => $r->wave->name,
            'Kelas' => static fn (Registration $r): string => $r->classType->name,
            'Asal sekolah' => static fn (Registration $r): ?string => $r->origin_school_name,
            'NPSN asal sekolah' => static fn (Registration $r): ?string => $r->origin_school_npsn,
            'Tahun lulus' => static fn (Registration $r): ?int => $r->graduation_year,
            'Nomor HP' => static fn (Registration $r): string => $r->contact_phone,
            'Pemilik nomor HP' => static fn (Registration $r): string => $r->contact_phone_owner->label(),
            'Cara mendaftar' => static fn (Registration $r): string => $r->method->label(),
            'Waktu daftar' => static fn (Registration $r): string => $r->registered_at->copy()->setTimezone($zone)->format('Y-m-d H:i'),
            'Status pendaftaran' => static fn (Registration $r): string => $r->status->label(),
            'Status berkas' => static fn (Registration $r): string => $r->document_status->label(),
            'Mungkin ganda' => static fn (Registration $r): string => $r->possible_duplicate ? 'Ya' : 'Tidak',
        ];
    }

    /**
     * @return list<string>
     */
    public static function headers(): array
    {
        return array_keys(self::all());
    }

    /**
     * Relations the columns read, loaded with each chunk. Only the student columns the whitelist needs are selected.
     *
     * @return array<int|string, string>
     */
    public static function relations(): array
    {
        return [
            'student:id,full_name,gender,birth_place,birth_date,nisn',
            'academicYear:id,name',
            'wave:id,name',
            'classType:id,name',
        ];
    }
}
