<?php

declare(strict_types=1);

namespace App\Modules\Tes\Attendance;

use App\Modules\Berkas\Enums\StudentDocumentStatus;
use App\Modules\Berkas\Models\StudentDocument;
use App\Modules\Berkas\Models\StudentDocumentVersion;
use App\Modules\Pendaftaran\Models\Registration;
use Illuminate\Database\Eloquent\Builder;

/** The picture staff compare the face with: the document marked "show on card", the same one the card prints (D-247). */
final class CardPhoto
{
    private const array IMAGES = ['image/jpeg', 'image/png', 'image/webp'];

    public function of(Registration $registration): ?StudentDocumentVersion
    {
        $version = StudentDocument::query()
            ->where('registration_id', $registration->id)
            ->whereHas('documentType', static fn (Builder $query) => $query->where('show_on_card', true))
            ->whereNotIn('status', [StudentDocumentStatus::Belum->value, StudentDocumentStatus::Ditolak->value])
            ->with('currentVersion')
            ->first()
            ?->currentVersion;

        return $version instanceof StudentDocumentVersion && in_array($version->mime, self::IMAGES, true) ? $version : null;
    }
}
