<?php

declare(strict_types=1);

namespace Modules\Pendaftaran\Services;

use CodeIgniter\Shield\Entities\User;
use Modules\Pendaftaran\Models\ClassTypeModel;
use Modules\Pendaftaran\Models\RegistrationWaveModel;

/**
 * What a staff user may change on a registration (overhaul stage 8): the `changes` prop of the
 * registration detail page, typed as `AdminChanges` in app/Modules/Pendaftaran/Pages/Admin/types.ts and
 * drawn by Pages/Admin/components/ChangeActions.tsx. The posts go to Controllers\Admin\PendaftarForm.
 *
 * pendaftar.edit allows the correction form and the class, wave and status changes; pendaftar.delete the
 * delete. A move is offered only when there is somewhere else to move to; `current` is the current value
 * (an id as a string, or the status code), and the options always hold it so the dialog can name it.
 * A deleted registration offers nothing.
 */
final class AdminChanges
{
    /**
     * @param array<string, mixed> $registration registrations row joined with its student (RegistrationModel::withStudent)
     *
     * @return array{editUrl: string|null, classChange: array<string, mixed>|null, waveChange: array<string, mixed>|null, statusChange: array<string, mixed>|null, deleteAction: string|null}
     */
    public static function props(array $registration, User $user): array
    {
        $props = ['editUrl' => null, 'classChange' => null, 'waveChange' => null, 'statusChange' => null, 'deleteAction' => null];
        $id    = (int) $registration['id'];

        if (! empty($registration['deleted_at'])) {
            return $props;
        }

        if ($user->can('pendaftar.edit')) {
            $props['editUrl']      = url_to('pendaftar.ubah', $id);
            $props['classChange']  = self::move(url_to('pendaftar.kelas', $id), (string) (int) $registration['class_type_id'], self::classOptions((int) $registration['class_type_id']));
            $props['waveChange']   = self::move(url_to('pendaftar.gelombang', $id), (string) (int) $registration['wave_id'], self::waveOptions((int) $registration['academic_year_id']));
            $props['statusChange'] = [
                'action'  => url_to('pendaftar.status', $id),
                'current' => (string) $registration['status'],
                'options' => array_map(static fn (string $status): array => ['value' => $status, 'label' => lang('Status.applicant.' . $status)], RegistrationStatus::AREAS['status']),
            ];
        }

        if ($user->can('pendaftar.delete')) {
            $props['deleteAction'] = url_to('pendaftar.hapus', $id);
        }

        return $props;
    }

    /**
     * @param list<array{value: string, label: string}> $options
     *
     * @return array{action: string, current: string, options: list<array{value: string, label: string}>}|null
     */
    private static function move(string $action, string $current, array $options): ?array
    {
        $others = array_filter($options, static fn (array $option): bool => $option['value'] !== $current);

        return $others === [] ? null : ['action' => $action, 'current' => $current, 'options' => $options];
    }

    /**
     * Active classes, plus the current one when it was switched off since.
     *
     * @return list<array{value: string, label: string}>
     */
    private static function classOptions(int $currentId): array
    {
        $model   = model(ClassTypeModel::class, false);
        $classes = $model->active();

        if (! in_array($currentId, array_map('intval', array_column($classes, 'id')), true)) {
            $current = $model->withDeleted()->find($currentId);

            if ($current !== null) {
                array_unshift($classes, $current);
            }
        }

        return array_map(static fn (array $class): array => ['value' => (string) (int) $class['id'], 'label' => (string) $class['name']], $classes);
    }

    /**
     * Every wave of the registration's academic year, with its status ("Gelombang 1 (Ditutup)").
     *
     * @return list<array{value: string, label: string}>
     */
    private static function waveOptions(int $yearId): array
    {
        $resolver = new WaveResolver();

        return array_map(static fn (array $wave): array => [
            'value' => (string) (int) $wave['id'],
            'label' => lang('PendaftarForm.waveOption', [(string) $wave['name'], lang('Pendaftaran.waveStatus.' . $resolver->status($wave))]),
        ], model(RegistrationWaveModel::class, false)->forYear($yearId));
    }
}
