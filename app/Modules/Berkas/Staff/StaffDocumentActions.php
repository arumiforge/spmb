<?php

declare(strict_types=1);

namespace App\Modules\Berkas\Staff;

use App\Models\User;
use App\Modules\Berkas\Enums\StudentDocumentStatus;
use App\Modules\Berkas\Models\StudentDocument;
use App\Modules\Berkas\Uploads\UploadRefused;
use App\Modules\Berkas\Uploads\UploadService;
use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pendaftaran\Models\RegistrationHistory;
use App\Modules\Pengaturan\Enums\DocumentKind;
use App\Modules\Pengaturan\Models\DocumentType;
use Illuminate\Database\Connection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * What staff do with one document of a registration (D-253): check an uploaded file, note a paper document as
 * received, or upload a replacement for the family. Each change writes a registration_history row (area `berkas`,
 * values `<type code>:<status>`), is audited through the StudentDocument model and works `document_status` out again.
 * A cancelled registration cannot be changed.
 */
final readonly class StaffDocumentActions
{
    public function __construct(
        private DocumentProgressCalculator $progress,
        private UploadService $uploads,
    ) {}

    /**
     * Accept, reject or ask to fix the current file. A reason is required unless the file is accepted.
     *
     * @throws ValidationException
     */
    public function verify(Registration $registration, DocumentType $type, StudentDocumentStatus $verdict, ?string $note, User $staff): StudentDocument
    {
        $note = $this->clean($note);

        if (! in_array($verdict, [StudentDocumentStatus::Diterima, StudentDocumentStatus::Ditolak, StudentDocumentStatus::PerluDiperbaiki], true)) {
            throw ValidationException::withMessages(['verdict' => BerkasCopy::get('errors.verdict')]);
        }

        if ($verdict !== StudentDocumentStatus::Diterima && $note === null) {
            throw ValidationException::withMessages(['note' => BerkasCopy::get('errors.noteRequired')]);
        }

        return $this->change($registration, $type, $staff, function (StudentDocument $document) use ($type, $verdict, $note, $staff): void {
            if ($type->kind !== DocumentKind::Upload) {
                throw ValidationException::withMessages(['verdict' => BerkasCopy::get('errors.paperOnly')]);
            }

            if ($document->current_version_id === null) {
                throw ValidationException::withMessages(['verdict' => BerkasCopy::get('errors.noFile')]);
            }

            $document->forceFill([
                'status' => $verdict,
                'verified_by' => $staff->id,
                'verified_at' => now(),
                'note' => $note,
            ])->save();
        }, $note);
    }

    /**
     * Note a paper document as handed over.
     *
     * @throws ValidationException
     */
    public function receive(Registration $registration, DocumentType $type, ?string $receiptNote, User $staff): StudentDocument
    {
        $receiptNote = $this->clean($receiptNote);

        return $this->change($registration, $type, $staff, function (StudentDocument $document) use ($type, $receiptNote, $staff): void {
            if ($type->kind !== DocumentKind::Paper) {
                throw ValidationException::withMessages(['receipt_note' => BerkasCopy::get('errors.uploadOnly')]);
            }

            $document->forceFill([
                'status' => StudentDocumentStatus::Diterima,
                'received_at' => now(),
                'received_by' => $staff->id,
                'receipt_note' => $receiptNote,
            ])->save();
        }, $receiptNote);
    }

    /**
     * Keep a replacement file from the family as the document's new version; it is checked again.
     *
     * @throws ValidationException
     */
    public function replace(Registration $registration, DocumentType $type, UploadedFile $file, User $staff): StudentDocument
    {
        return $this->change($registration, $type, $staff, function (StudentDocument $document) use ($type, $file, $staff): void {
            if ($type->kind !== DocumentKind::Upload) {
                throw ValidationException::withMessages(['file' => BerkasCopy::get('errors.paperOnly')]);
            }

            try {
                $this->uploads->storeStaffVersion($document, $type, $file, $staff->id);
            } catch (UploadRefused $refused) {
                throw ValidationException::withMessages(['file' => $refused->getMessage()]);
            }
        });
    }

    /**
     * @param  callable(StudentDocument): void  $apply
     *
     * @throws ValidationException
     */
    private function change(Registration $registration, DocumentType $type, User $staff, callable $apply, ?string $reason = null): StudentDocument
    {
        return $this->connection()->transaction(function () use ($registration, $type, $staff, $apply, $reason): StudentDocument {
            $locked = Registration::query()->whereKey($registration->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === RegistrationStatus::Cancelled) {
                throw ValidationException::withMessages(['registration' => BerkasCopy::get('errors.cancelled')]);
            }

            $document = StudentDocument::query()->firstOrNew([
                'registration_id' => $locked->id,
                'document_type_id' => $type->id,
            ]);

            if (! $document->exists) {
                $document->student_id = $locked->student_id;
                $document->status = StudentDocumentStatus::Belum;
                $document->save();
            }

            $before = $document->status;
            $apply($document);

            RegistrationHistory::query()->create([
                'registration_id' => $locked->id,
                'area' => 'berkas',
                'from_value' => $type->code.':'.$before->value,
                'to_value' => $type->code.':'.$document->status->value,
                'reason' => $reason,
                'changed_by' => $staff->id,
            ]);

            $this->progress->refresh($locked, $staff->id);
            $registration->setRawAttributes($locked->getAttributes(), true);

            return $document;
        });
    }

    private function clean(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private function connection(): Connection
    {
        $connection = DB::connection('tenant');
        assert($connection instanceof Connection);

        return $connection;
    }
}
