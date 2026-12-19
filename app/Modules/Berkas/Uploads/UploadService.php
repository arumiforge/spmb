<?php

declare(strict_types=1);

namespace App\Modules\Berkas\Uploads;

use App\Modules\Berkas\Enums\StudentDocumentStatus;
use App\Modules\Berkas\Models\StudentDocument;
use App\Modules\Berkas\Models\StudentDocumentVersion;
use App\Modules\Berkas\Models\UploadDraft;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pendaftaran\Models\RegistrationDraft;
use App\Modules\Pengaturan\Enums\DocumentKind;
use App\Modules\Pengaturan\Models\DocumentType;
use App\Platform\Plans\PlanLimitKey;
use App\Platform\Plans\PlanLimits;
use App\Platform\Settings\Contracts\SchoolSettings;
use App\Tenancy\Tasks\PrefixStorageTask;
use finfo;
use Illuminate\Database\Connection;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Throwable;

/**
 * Applicant uploads (D-244): files of a form draft, their move into student documents at submit, and the storage
 * count of the plan. Files live on the per-school `school` disk (never public) under `drafts/<draft id>/` and
 * `documents/<registration id>/` with random names.
 *
 * Rules per upload: the document type must be active, uploaded and asked in the form; the extension must be one of
 * the type's; the content (fileinfo) must really be that type. Photos (JPG, PNG, WebP) above
 * `documents.image_upload_limit_kb` are refused at once, the others are re-encoded (ImageReencoder) and must then fit
 * `max_size_kb`; PDFs are kept as sent and must fit `max_size_kb`. `plan.storage_mb` counts every version and draft.
 *
 * No state between calls (Octane): the disk is looked up on every call, so it always has the current school's root.
 */
final readonly class UploadService
{
    public const string DRAFTS = 'drafts';

    public const string DOCUMENTS = 'documents';

    /** Minutes a preview link stays valid. */
    public const int PREVIEW_MINUTES = 5;

    /** What the content of each accepted extension must be. */
    public const array MIME_TYPES = [
        'jpg' => 'image/jpeg',
        'png' => 'image/png',
        'webp' => 'image/webp',
        'pdf' => 'application/pdf',
    ];

    public const array IMAGE_EXTENSIONS = ['jpg', 'png', 'webp'];

    public function __construct(
        private SchoolSettings $settings,
        private PlanLimits $limits,
        private ImageReencoder $images,
    ) {}

    /**
     * Whether applicants may upload a file for `$type` in the form.
     */
    public static function acceptsUploads(DocumentType $type): bool
    {
        return $type->is_active && $type->kind === DocumentKind::Upload && $type->in_form && ! $type->trashed();
    }

    /**
     * Keeps `$file` as the draft's upload for `$type`, replacing an earlier one.
     *
     * @throws UploadRefused
     */
    public function storeDraftUpload(RegistrationDraft $draft, DocumentType $type, UploadedFile $file): UploadDraft
    {
        if (! self::acceptsUploads($type)) {
            throw UploadRefused::because(UploadRefused::NOT_ACCEPTED, 'notAccepted');
        }

        [$extension, $contents, $newSize, $path] = $this->checkedFile($type, $file);

        $previous = UploadDraft::query()->where('registration_draft_id', $draft->id)->where('document_type_id', $type->id)->first();
        $this->assertRoom($newSize - ($previous === null ? 0 : $previous->size_bytes));

        $stored = $this->randomPath(self::DRAFTS.'/'.$draft->id, $extension);
        $disk = $this->disk();

        if ($contents === null) {
            $disk->putFileAs(dirname($stored), $file, basename($stored));
            $sha256 = (string) hash_file('sha256', $path);
        } else {
            $disk->put($stored, $contents);
            $sha256 = hash('sha256', $contents);
        }

        try {
            [$upload, $oldPath] = $this->connection()->transaction(function () use ($draft, $type, $file, $stored, $newSize, $sha256, $extension): array {
                // One upload per type: the draft row is locked so two uploads at once cannot both insert.
                RegistrationDraft::query()->whereKey($draft->id)->lockForUpdate()->first();
                $old = UploadDraft::query()->where('registration_draft_id', $draft->id)->where('document_type_id', $type->id)->first();
                $old?->delete();

                $upload = UploadDraft::query()->create([
                    'registration_draft_id' => $draft->id,
                    'document_type_id' => $type->id,
                    'file_path' => $stored,
                    'original_name' => $this->originalName($file->getClientOriginalName(), $type, $extension),
                    'mime' => self::MIME_TYPES[$extension],
                    'size_bytes' => $newSize,
                    'sha256' => $sha256,
                ]);

                return [$upload, $old?->file_path];
            });
        } catch (Throwable $exception) {
            $disk->delete($stored);

            throw $exception;
        }

        if (is_string($oldPath) && $oldPath !== $stored) {
            $disk->delete($oldPath);
        }

        return $upload;
    }

    /**
     * Keeps `$file` as a new version of `$document`, uploaded by a staff member (D-253): the same checks, re-encoding
     * and storage as an applicant upload, for any active upload type (also those not asked in the form). The document
     * goes back to "uploaded" (it is checked again) and loses the earlier verdict; earlier versions stay. Inside an
     * outer transaction (the backup form saves the registration and its files together) the stored file is deleted
     * again when that transaction rolls back.
     *
     * @throws UploadRefused
     */
    public function storeStaffVersion(StudentDocument $document, DocumentType $type, UploadedFile $file, int $staffId): StudentDocumentVersion
    {
        if (! $type->is_active || $type->kind !== DocumentKind::Upload || $type->trashed()) {
            throw UploadRefused::because(UploadRefused::NOT_ACCEPTED, 'notAccepted');
        }

        [$extension, $contents, $newSize, $path] = $this->checkedFile($type, $file);
        $this->assertRoom($newSize);

        $stored = $this->randomPath(self::DOCUMENTS.'/'.$document->registration_id, $extension);
        $disk = $this->disk();

        if ($contents === null) {
            $disk->putFileAs(dirname($stored), $file, basename($stored));
            $sha256 = (string) hash_file('sha256', $path);
        } else {
            $disk->put($stored, $contents);
            $sha256 = hash('sha256', $contents);
        }

        try {
            $connection = $this->connection();

            return $connection->transaction(function () use ($connection, $document, $type, $file, $stored, $newSize, $sha256, $extension, $staffId): StudentDocumentVersion {
                $connection->afterRollBack(static fn () => Storage::disk(PrefixStorageTask::DISK)->delete($stored));

                $version = StudentDocumentVersion::query()->create([
                    'student_document_id' => $document->id,
                    'file_path' => $stored,
                    'original_name' => $this->originalName($file->getClientOriginalName(), $type, $extension),
                    'mime' => self::MIME_TYPES[$extension],
                    'size_bytes' => $newSize,
                    'sha256' => $sha256,
                    'uploaded_by' => $staffId,
                ]);

                $document->forceFill([
                    'status' => StudentDocumentStatus::Diunggah,
                    'current_version_id' => $version->id,
                    'verified_by' => null,
                    'verified_at' => null,
                    'note' => null,
                ])->save();

                return $version;
            });
        } catch (Throwable $exception) {
            $disk->delete($stored);

            throw $exception;
        }
    }

    public function deleteDraftUpload(UploadDraft $upload): void
    {
        $path = $upload->file_path;
        $upload->delete();
        $this->deleteAfterCommit([$path]);
    }

    /**
     * The uploads of a draft, oldest first.
     *
     * @return Collection<int, UploadDraft>
     */
    public function draftUploads(RegistrationDraft $draft): Collection
    {
        return UploadDraft::query()->where('registration_draft_id', $draft->id)->orderBy('id')->get()->toBase();
    }

    /**
     * Deletes every file of a draft (`drafts/<id>/`). The rows go with the draft (foreign key cascade); call this when
     * a draft is deleted (pendaftaran:drafts:prune, starting over).
     */
    public function deleteDraftFiles(RegistrationDraft|int $draft): void
    {
        $id = $draft instanceof RegistrationDraft ? $draft->id : $draft;
        $this->disk()->deleteDirectory(self::DRAFTS.'/'.$id);
    }

    /**
     * Bytes the school stores for applicants: every document version and every draft upload.
     */
    public function usedBytes(): int
    {
        $versions = StudentDocumentVersion::query()->sum('size_bytes');
        $drafts = UploadDraft::query()->sum('size_bytes');

        return (int) $versions + (int) $drafts;
    }

    /**
     * Moves the draft's uploads into the registration's documents (one StudentDocument per type, a new version each)
     * and deletes the upload rows. Meant to run inside the submit transaction: each file is copied to
     * `documents/<registration id>/`; the draft file is deleted only after the transaction commits, and the copy is
     * deleted when it rolls back, so the draft stays complete for another try.
     *
     * @throws UploadRefused when a draft file is gone (the applicant uploads it again)
     */
    public function promote(RegistrationDraft $draft, Registration $registration): void
    {
        $disk = $this->disk();
        $copied = [];
        $sources = [];

        try {
            foreach ($this->draftUploads($draft) as $upload) {
                if (! $disk->exists($upload->file_path)) {
                    throw UploadRefused::because(UploadRefused::MISSING, 'missing', ['name' => $upload->original_name]);
                }

                $target = $this->randomPath(self::DOCUMENTS.'/'.$registration->id, pathinfo($upload->file_path, PATHINFO_EXTENSION));
                $disk->copy($upload->file_path, $target);
                $copied[] = $target;
                $sources[] = $upload->file_path;

                $document = StudentDocument::query()->firstOrNew([
                    'registration_id' => $registration->id,
                    'document_type_id' => $upload->document_type_id,
                ]);
                $document->student_id = $registration->student_id;
                $document->status = StudentDocumentStatus::Diunggah;
                $document->save();

                $version = StudentDocumentVersion::query()->create([
                    'student_document_id' => $document->id,
                    'file_path' => $target,
                    'original_name' => $upload->original_name,
                    'mime' => $upload->mime,
                    'size_bytes' => $upload->size_bytes,
                    'sha256' => $upload->sha256,
                    'uploaded_by' => null,
                ]);

                $document->current_version_id = $version->id;
                $document->save();
                $upload->delete();
            }
        } catch (Throwable $exception) {
            $disk->delete($copied);

            throw $exception;
        }

        $connection = $this->connection();

        if ($connection->transactionLevel() > 0) {
            $connection->afterRollBack(static fn () => Storage::disk(PrefixStorageTask::DISK)->delete($copied));
        }

        $this->deleteAfterCommit($sources);
    }

    /**
     * A link to look at a draft upload, valid for PREVIEW_MINUTES (route `berkas.lihat`, which also checks the draft
     * in the session).
     */
    public function previewUrl(UploadDraft $upload): string
    {
        return URL::temporarySignedRoute('berkas.lihat', now()->addMinutes(self::PREVIEW_MINUTES), ['uploadDraft' => $upload->id], absolute: false);
    }

    /**
     * What the JSON endpoints send for an upload.
     *
     * @return array{id: int, document_type_id: int, name: string, size: int, mime: string, preview_url: string}
     */
    public function present(UploadDraft $upload): array
    {
        return [
            'id' => $upload->id,
            'document_type_id' => $upload->document_type_id,
            'name' => $upload->original_name,
            'size' => $upload->size_bytes,
            'mime' => $upload->mime,
            'preview_url' => $this->previewUrl($upload),
        ];
    }

    public function disk(): FilesystemAdapter
    {
        $disk = Storage::disk(PrefixStorageTask::DISK);
        assert($disk instanceof FilesystemAdapter);

        return $disk;
    }

    /**
     * Checks an upload for `$type` and re-encodes photos: the extension, the content (or null to keep the file as
     * sent), the size to store and the temporary path.
     *
     * @return array{0: string, 1: string|null, 2: int, 3: string}
     *
     * @throws UploadRefused
     */
    private function checkedFile(DocumentType $type, UploadedFile $file): array
    {
        $path = $file->getRealPath();

        if (! $file->isValid() || ! is_string($path) || $path === '') {
            throw UploadRefused::because(UploadRefused::FAILED, 'failed');
        }

        $extension = $this->checkedExtension($type, $file, $path);
        $maxBytes = $type->max_size_kb * 1024;
        $size = (int) $file->getSize();

        if (in_array($extension, self::IMAGE_EXTENSIONS, true)) {
            $limitKb = $this->integer('documents.image_upload_limit_kb', 10240);

            if ($size > $limitKb * 1024) {
                throw UploadRefused::because(UploadRefused::IMAGE_TOO_BIG, 'imageTooBig', ['size' => $this->readableSize($limitKb)]);
            }

            $contents = $this->images->reencode(
                $path,
                $extension,
                $this->integer('documents.image_max_edge', 1600),
                $this->integer('documents.image_quality', 80),
            );

            if ($contents === null) {
                throw UploadRefused::because(UploadRefused::UNREADABLE, 'unreadable');
            }
        } else {
            $contents = null;
        }

        $newSize = $contents === null ? $size : strlen($contents);

        if ($newSize > $maxBytes) {
            throw UploadRefused::because(UploadRefused::TOO_BIG, 'tooBig', ['size' => $this->readableSize($type->max_size_kb)]);
        }

        return [$extension, $contents, $newSize, $path];
    }

    /**
     * The upload's extension (jpeg as jpg) when the type accepts it and the content really is that type.
     *
     * @throws UploadRefused
     */
    private function checkedExtension(DocumentType $type, UploadedFile $file, string $path): string
    {
        $allowed = array_values(array_unique(array_map($this->normalise(...), array_intersect($type->extensionList(), DocumentType::ALLOWED_EXTENSIONS))));
        $extension = $this->normalise($file->getClientOriginalExtension());
        $sniffed = new finfo(FILEINFO_MIME_TYPE)->file($path);

        if (! in_array($extension, $allowed, true) || $sniffed !== (self::MIME_TYPES[$extension] ?? null)) {
            throw UploadRefused::because(UploadRefused::TYPE, 'type', ['types' => $this->typeList($allowed)]);
        }

        return $extension;
    }

    /**
     * @throws UploadRefused when the new bytes do not fit the plan's storage
     */
    private function assertRoom(int $extraBytes): void
    {
        $limit = $this->limits->limit(PlanLimitKey::StorageMb);

        if (! is_int($limit) && ! is_numeric($limit)) {
            return;
        }

        if ($this->usedBytes() + max(0, $extraBytes) > (int) $limit * 1024 * 1024) {
            throw UploadRefused::because(UploadRefused::STORAGE_FULL, 'storageFull');
        }
    }

    /**
     * @param  list<string>  $paths
     */
    private function deleteAfterCommit(array $paths): void
    {
        if ($paths === []) {
            return;
        }

        $connection = $this->connection();

        if ($connection->transactionLevel() === 0) {
            $this->disk()->delete($paths);

            return;
        }

        $connection->afterCommit(static fn () => Storage::disk(PrefixStorageTask::DISK)->delete($paths));
    }

    private function randomPath(string $directory, string $extension): string
    {
        return $directory.'/'.Str::lower(Str::random(40)).'.'.$extension;
    }

    private function connection(): Connection
    {
        $connection = DB::connection('tenant');
        assert($connection instanceof Connection);

        return $connection;
    }

    private function integer(string $key, int $default): int
    {
        $value = $this->settings->get($key, $default);

        return is_int($value) ? $value : (is_numeric($value) ? (int) $value : $default);
    }

    private function normalise(string $extension): string
    {
        $extension = strtolower(trim($extension));

        return $extension === 'jpeg' ? 'jpg' : $extension;
    }

    /**
     * @param  list<string>  $extensions
     */
    private function typeList(array $extensions): string
    {
        $names = array_map(strtoupper(...), $extensions);
        $last = array_pop($names);

        if ($names === []) {
            return (string) $last;
        }

        $or = __('Berkas.or');

        return implode(', ', $names).' '.(is_string($or) ? $or : 'atau').' '.$last;
    }

    /** "500 KB", "2 MB", "1,5 MB" (Indonesian decimal comma). */
    private function readableSize(int $kilobytes): string
    {
        if ($kilobytes < 1024) {
            return $kilobytes.' KB';
        }

        return rtrim(rtrim(number_format($kilobytes / 1024, 1, ',', ''), '0'), ',').' MB';
    }

    /** The name the applicant gave (no folders, at most 200 characters), or the document type's name. */
    private function originalName(string $original, DocumentType $type, string $extension): string
    {
        $name = trim(str_replace(['/', '\\', "\0"], '', basename($original)));

        if ($name === '' || $name === '.') {
            $name = Str::slug($type->name).'.'.$extension;
        }

        return Str::limit($name, 200, '');
    }
}
