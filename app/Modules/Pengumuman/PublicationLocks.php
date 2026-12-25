<?php

declare(strict_types=1);

namespace App\Modules\Pengumuman;

use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pengumuman\Models\AdmissionResult;
use App\Modules\Pengumuman\Models\Announcement;
use Illuminate\Database\Eloquent\Collection;

/**
 * Row locks of this module's services, always in this order inside one tenant transaction: announcement, registrations
 * by id, results by id. Whoever holds the registrations reads the announcement afterwards, so a result never becomes
 * public through an announcement that was just taken back.
 */
final class PublicationLocks
{
    public static function announcement(int $id): ?Announcement
    {
        return Announcement::query()->whereKey($id)->lockForUpdate()->first();
    }

    /**
     * @param  list<int>  $ids
     * @return Collection<int, Registration> by id, deleted ones included
     */
    public static function registrations(array $ids): Collection
    {
        return Registration::query()->withTrashed()->whereKey($ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
    }

    /**
     * The results of registrations that are locked already.
     *
     * @param  list<int>  $registrationIds
     * @return Collection<int, AdmissionResult> by registration id
     */
    public static function results(array $registrationIds): Collection
    {
        return AdmissionResult::query()->with(['outcome', 'classType'])->whereIn('registration_id', $registrationIds)
            ->orderBy('id')->lockForUpdate()->get()->keyBy('registration_id');
    }
}
