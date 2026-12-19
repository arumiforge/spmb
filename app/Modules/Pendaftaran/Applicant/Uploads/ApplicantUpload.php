<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Applicant\Uploads;

use App\Modules\Berkas\Uploads\UploadRefused;
use App\Modules\Berkas\Uploads\UploadService;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pendaftaran\Models\RegistrationDraft;
use App\Modules\Pengaturan\Models\DocumentType;
use App\Platform\Audit\Contracts\AuditActor;
use App\Platform\Audit\Contracts\AuditActorResolver;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * An applicant's upload from the status page (D-246), through Berkas's UploadService with the same file rules as the
 * form (R11): the file is kept on a short-lived draft made for this upload only, then promoted into the registration's
 * documents (a new version, status "uploaded") in one transaction, and the draft is deleted. Audited as the applicant
 * (AuditActor::guest()).
 */
final readonly class ApplicantUpload
{
    /** How long the helper draft may live if this request dies half-way (the drafts prune job removes it). */
    private const int DRAFT_MINUTES = 10;

    public function __construct(
        private UploadService $uploads,
        private UploadableDocuments $documents,
        private AuditActorResolver $actors,
    ) {}

    /**
     * @throws ValidationException on `file` when the type is not open for upload or the file is refused
     */
    public function store(Registration $registration, DocumentType $type, UploadedFile $file, string $locale): void
    {
        if (! $this->documents->allows($registration, $type)) {
            throw ValidationException::withMessages(['file' => trans('PendaftaranStatusData.upload_closed')]);
        }

        $this->actors->actingAs(AuditActor::guest(), function () use ($registration, $type, $file, $locale): void {
            $draft = RegistrationDraft::query()->create([
                'token_hash' => RegistrationDraft::hashToken(Str::random(64)),
                'academic_year_id' => $registration->academic_year_id,
                'wave_id' => $registration->wave_id,
                'class_type_id' => $registration->class_type_id,
                'form_definition_id' => $registration->form_definition_id,
                'method' => $registration->method,
                'locale' => $locale,
                'current_step' => null,
                'data' => [],
                'expires_at' => now()->addMinutes(self::DRAFT_MINUTES),
            ]);

            try {
                $this->uploads->storeDraftUpload($draft, $type, $file);
                DB::connection('tenant')->transaction(fn () => $this->uploads->promote($draft, $registration));
            } catch (UploadRefused $refused) {
                throw ValidationException::withMessages(['file' => $refused->getMessage()]);
            } finally {
                $draft->delete();
                $this->uploads->deleteDraftFiles($draft);
            }
        });
    }
}
