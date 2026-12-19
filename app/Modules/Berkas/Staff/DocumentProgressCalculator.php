<?php

declare(strict_types=1);

namespace App\Modules\Berkas\Staff;

use App\Modules\Berkas\Enums\StudentDocumentStatus;
use App\Modules\Berkas\Models\StudentDocument;
use App\Modules\Pendaftaran\Enums\DocumentProgress;
use App\Modules\Pendaftaran\Enums\RegistrationMethod;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pendaftaran\Models\RegistrationHistory;
use App\Modules\Pengaturan\Enums\DocumentDue;
use App\Modules\Pengaturan\Models\DocumentType;
use Illuminate\Support\Collection;

/**
 * The one place that works out `registrations.document_status` (D-253). The document types that apply to a
 * registration are the active ones whose due moment for its method (`due_self` for "mandiri", `due_assisted` for
 * "dibantu") is not "none". A type counts as accepted when its document is "diterima", or when the same student had it
 * accepted in another registration (the family is never asked twice).
 *
 * - `incomplete` (Belum lengkap): a required type due at registration is missing, rejected or needs fixing, except a
 *   missing type that may follow (`may_follow`).
 * - `pending` (Menunggu diperiksa): nothing is missing, and at least one document (required or not) waits for a check.
 * - `to_follow` (Menyusul): nothing is missing or waiting, but a required type is still to come: one due at
 *   re-registration, or one that may follow.
 * - `complete` (Lengkap): every required type is accepted.
 *
 * Every change writes a `document_status` row in registration_history; the registration's own audit trail records it
 * too (the model is Auditable).
 */
final class DocumentProgressCalculator
{
    /**
     * The document types that apply to `$registration`, in display order.
     *
     * @return Collection<int, DocumentType>
     */
    public function applicableTypes(Registration $registration): Collection
    {
        return DocumentType::query()->active()->ordered()->get()
            ->filter(fn (DocumentType $type): bool => $this->due($type, $registration) !== DocumentDue::None)
            ->values()
            ->toBase();
    }

    public function due(DocumentType $type, Registration $registration): DocumentDue
    {
        return $registration->method === RegistrationMethod::Dibantu ? $type->due_assisted : $type->due_self;
    }

    /**
     * Type ids the student had accepted in another registration.
     *
     * @return list<int>
     */
    public function acceptedEarlier(Registration $registration): array
    {
        $ids = StudentDocument::query()
            ->where('student_id', $registration->student_id)
            ->where('registration_id', '!=', $registration->id)
            ->where('status', StudentDocumentStatus::Diterima)
            ->get(['document_type_id'])
            ->map(static fn (StudentDocument $document): int => $document->document_type_id)
            ->all();

        return array_values(array_unique($ids));
    }

    public function compute(Registration $registration): DocumentProgress
    {
        /** @var Collection<int, StudentDocument> $documents */
        $documents = StudentDocument::query()->where('registration_id', $registration->id)->get()->keyBy('document_type_id');
        $earlier = $this->acceptedEarlier($registration);
        $pending = $documents->contains(static fn (StudentDocument $document): bool => $document->status === StudentDocumentStatus::Diunggah);
        $toFollow = false;

        foreach ($this->applicableTypes($registration) as $type) {
            if (! $type->is_required) {
                continue;
            }

            $status = $documents->get($type->id)->status ?? StudentDocumentStatus::Belum;

            if ($status === StudentDocumentStatus::Diterima || in_array($type->id, $earlier, true) || $status === StudentDocumentStatus::Diunggah) {
                continue;
            }

            if ($this->due($type, $registration) === DocumentDue::Reregistration || ($type->may_follow && $status === StudentDocumentStatus::Belum)) {
                $toFollow = true;

                continue;
            }

            return DocumentProgress::Incomplete;
        }

        return match (true) {
            $pending => DocumentProgress::Pending,
            $toFollow => DocumentProgress::ToFollow,
            default => DocumentProgress::Complete,
        };
    }

    /**
     * Works the status out again and keeps it, with a history row when it changed.
     */
    public function refresh(Registration $registration, ?int $changedBy): DocumentProgress
    {
        $progress = $this->compute($registration);
        $previous = $registration->document_status;

        if ($previous === $progress) {
            return $progress;
        }

        $registration->document_status = $progress;
        $registration->save();

        RegistrationHistory::query()->create([
            'registration_id' => $registration->id,
            'area' => 'document_status',
            'from_value' => $previous?->value,
            'to_value' => $progress->value,
            'changed_by' => $changedBy,
        ]);

        return $progress;
    }
}
