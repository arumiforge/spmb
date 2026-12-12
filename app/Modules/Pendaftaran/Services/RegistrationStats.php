<?php

declare(strict_types=1);

namespace Modules\Pendaftaran\Services;

use Modules\Pendaftaran\Models\AcademicYearModel;
use Modules\Pendaftaran\Models\RegistrationWaveModel;

/**
 * Counts of registrations for the dashboard (one academic year; deleted and cancelled registrations
 * left out). "online" counts self-registrations (mandiri), "offline" those helped at the school.
 */
class RegistrationStats
{
    /**
     * @return array{
     *     year: string, total: int, today: int, online: int, offline: int, complete: int, duplicates: int,
     *     waves: list<array{name: string, starts_on: string, ends_on: string, quota: int|null, count: int}>, noWave: int
     * }
     */
    public function summary(?int $academicYearId = null): array
    {
        $years = model(AcademicYearModel::class, false);
        $year  = $academicYearId === null ? $years->current() : $years->find($academicYearId);

        if ($year === null) {
            return ['year' => AcademicYearModel::currentCode(), 'total' => 0, 'today' => 0, 'online' => 0, 'offline' => 0, 'complete' => 0, 'duplicates' => 0, 'waves' => [], 'noWave' => 0];
        }

        $yearId = (int) $year['id'];
        $base   = static fn () => db_connect()->table('registrations')
            ->where('academic_year_id', $yearId)
            ->where('deleted_at', null)
            ->where('status !=', 'cancelled');

        $methods = array_column($base()->select('method, COUNT(*) AS n')->groupBy('method')->get()->getResultArray(), 'n', 'method');
        $perWave = array_map('intval', array_column($base()->select('wave_id, COUNT(*) AS n')->groupBy('wave_id')->get()->getResultArray(), 'n', 'wave_id'));
        $waves   = [];

        foreach (model(RegistrationWaveModel::class, false)->forYear($yearId) as $wave) {
            $waves[] = [
                'name'      => (string) $wave['name'],
                'starts_on' => substr((string) $wave['opens_at'], 0, 10),
                'ends_on'   => substr((string) $wave['closes_at'], 0, 10),
                'quota'     => $wave['quota'] === null ? null : (int) $wave['quota'],
                'count'     => $perWave[(int) $wave['id']] ?? 0,
            ];
        }

        return [
            'year'       => (string) $year['code'],
            'total'      => (int) array_sum($methods),
            'today'      => $base()->where('registered_at >=', date('Y-m-d 00:00:00'))->countAllResults(),
            'online'     => (int) ($methods['mandiri'] ?? 0),
            'offline'    => (int) ($methods['dibantu'] ?? 0),
            'complete'   => $base()->where('document_status', 'complete')->countAllResults(),
            'duplicates' => $base()->where('possible_duplicate', 1)->countAllResults(),
            'waves'      => $waves,
            'noWave'     => 0,
        ];
    }

    /**
     * Counts per class and per value of the registration, document and test areas (D-127) for the
     * dashboard, in the same year and with the same rows as summary(). Every class of the year's
     * registrations and every active class is listed, even with zero.
     *
     * @return array{classes: list<array{id: int, name: string, count: int}>, status: array<string, int>, documents: array<string, int>, test: array<string, int>}
     */
    public function breakdown(?int $academicYearId = null): array
    {
        $years = model(AcademicYearModel::class, false);
        $year  = $academicYearId === null ? $years->current() : $years->find($academicYearId);
        $areas = ['status' => 'status', 'documents' => 'document_status', 'test' => 'test_status'];
        $out   = ['classes' => [], 'status' => [], 'documents' => [], 'test' => []];

        foreach ($areas as $key => $column) {
            $out[$key] = array_fill_keys(RegistrationStatus::AREAS[$column], 0);
        }

        $yearId = $year === null ? 0 : (int) $year['id'];
        $base   = static fn () => db_connect()->table('registrations')
            ->where('academic_year_id', $yearId)
            ->where('deleted_at', null);

        // The registration area also counts cancelled registrations, so staff see how many there are.
        foreach ($base()->select('status AS v, COUNT(*) AS n')->groupBy('status')->get()->getResultArray() as $row) {
            $out['status'][(string) $row['v']] = (int) $row['n'];
        }

        foreach (['documents' => 'document_status', 'test' => 'test_status'] as $key => $column) {
            $rows = $base()->where('status !=', 'cancelled')->select($column . ' AS v, COUNT(*) AS n')->groupBy($column)->get()->getResultArray();

            foreach ($rows as $row) {
                $out[$key][(string) $row['v']] = (int) $row['n'];
            }
        }

        $perClass = array_map('intval', array_column(
            $base()->where('status !=', 'cancelled')->select('class_type_id, COUNT(*) AS n')->groupBy('class_type_id')->get()->getResultArray(),
            'n',
            'class_type_id',
        ));

        foreach (db_connect()->table('class_types')->where('deleted_at', null)->orderBy('sort_order')->orderBy('code')->get()->getResultArray() as $class) {
            $count = $perClass[(int) $class['id']] ?? 0;

            if ($count > 0 || (int) $class['is_active'] === 1) {
                $out['classes'][] = ['id' => (int) $class['id'], 'name' => (string) $class['name'], 'count' => $count];
            }
        }

        return $out;
    }
}
