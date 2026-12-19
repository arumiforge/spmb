<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Applicant\Uploads;

use App\Modules\Berkas\Enums\StudentDocumentStatus;
use App\Modules\Berkas\Models\StudentDocument;
use App\Modules\Berkas\Uploads\UploadService;
use App\Modules\Pendaftaran\Enums\RegistrationMethod;
use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pengaturan\Enums\DocumentDue;
use App\Modules\Pengaturan\Models\DocumentType;
use App\Platform\Settings\Contracts\SchoolSettings;

/**
 * The documents the applicant still has to send (D-246): types asked at registration for the registration's method
 * (or that already have a document) that are missing, rejected or need fixing. One place decides both what the status
 * page lists with an upload button and what the upload route accepts, so the two never disagree.
 */
final readonly class UploadableDocuments
{
    /** Document states the applicant may (re)send. */
    public const array OPEN_STATUSES = [
        StudentDocumentStatus::Belum,
        StudentDocumentStatus::Ditolak,
        StudentDocumentStatus::PerluDiperbaiki,
    ];

    public function __construct(private SchoolSettings $settings) {}

    /** Whether the school lets applicants upload on the status page (`status_page.uploads_enabled`). */
    public function enabled(): bool
    {
        return $this->settings->get('status_page.uploads_enabled', true) === true;
    }

    /**
     * The types still to send, in the school's order, each with its document (null when nothing was sent yet).
     *
     * @return list<array{type: DocumentType, document: StudentDocument|null}>
     */
    public function pending(Registration $registration): array
    {
        $documents = StudentDocument::query()
            ->where('registration_id', $registration->id)
            ->get()
            ->keyBy('document_type_id');

        $column = $registration->method === RegistrationMethod::Dibantu ? 'due_assisted' : 'due_self';
        $rows = [];

        foreach (DocumentType::query()->active()->ordered()->get() as $type) {
            $document = $documents->get($type->id);
            $document = $document instanceof StudentDocument ? $document : null;

            if ($this->isOpen($type, $document, $column)) {
                $rows[] = ['type' => $type, 'document' => $document];
            }
        }

        return $rows;
    }

    /**
     * Whether the applicant may upload a file for `$type` now: uploads on, registration not cancelled, a type the
     * form accepts uploads for, and still to send.
     */
    public function allows(Registration $registration, DocumentType $type): bool
    {
        if (! $this->canUploadAny($registration) || ! UploadService::acceptsUploads($type)) {
            return false;
        }

        $document = StudentDocument::query()
            ->where('registration_id', $registration->id)
            ->where('document_type_id', $type->id)
            ->first();

        $column = $registration->method === RegistrationMethod::Dibantu ? 'due_assisted' : 'due_self';

        return $this->isOpen($type, $document, $column);
    }

    /** Whether the upload button may show for one listed row. */
    public function buttonFor(Registration $registration, DocumentType $type): bool
    {
        return $this->canUploadAny($registration) && UploadService::acceptsUploads($type);
    }

    private function canUploadAny(Registration $registration): bool
    {
        return $this->enabled() && $registration->status !== RegistrationStatus::Cancelled;
    }

    private function isOpen(DocumentType $type, ?StudentDocument $document, string $column): bool
    {
        if (! $type->is_active || $type->trashed()) {
            return false;
        }

        if ($document instanceof StudentDocument) {
            return in_array($document->status, self::OPEN_STATUSES, true);
        }

        return $type->getAttribute($column) === DocumentDue::Registration;
    }
}
