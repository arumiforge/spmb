<?php

declare(strict_types=1);

namespace App\Modules\Berkas\Staff;

use App\Models\User;
use App\Modules\Berkas\Enums\StudentDocumentStatus;
use App\Modules\Berkas\Models\StudentDocument;
use App\Modules\Berkas\Models\StudentDocumentVersion;
use App\Modules\Berkas\Uploads\UploadService;
use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pengaturan\Enums\DocumentKind;
use App\Modules\Pengaturan\Models\DocumentType;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;

/**
 * The props of the DocumentsPanel component (app/Modules/Berkas/Pages/Staf/components/DocumentsPanel.tsx) for one
 * registration and one staff member: every document type that applies (DocumentProgressCalculator) plus any other type
 * the registration already has a document for, with its state, the current file and the links of the actions the
 * staff member may take. Files are reached only through short-lived signed links (route `antrean-berkas.lihat`).
 *
 * @phpstan-type DocumentFile array{name: string, size: int, mime: string, uploadedAt: string|null, uploadedBy: string|null, previewUrl: string|null}
 * @phpstan-type DocumentRow array{typeId: int, code: string, name: string, kind: string, required: bool, mayFollow: bool, due: string, status: string, acceptedEarlier: bool, file: DocumentFile|null, verifiedAt: string|null, verifiedBy: string|null, note: string|null, receivedAt: string|null, receivedBy: string|null, receiptNote: string|null, accept: array{extensions: list<string>, maxSizeKb: int}, urls: array{verify: string|null, receive: string|null, replace: string|null}}
 * @phpstan-type PanelData array{registrationId: int, cancelled: bool, documents: list<DocumentRow>, permissions: array{verify: bool, view: bool}, receiptUrl: string|null}
 */
final readonly class RegistrationDocumentsData
{
    public function __construct(private DocumentProgressCalculator $progress) {}

    /**
     * @return PanelData
     */
    public function for(Registration $registration, User $user): array
    {
        $gate = Gate::forUser($user);
        $canVerify = $gate->allows('pendaftar.verifikasi');
        $canView = $canVerify || $gate->allows('pendaftar.view');
        $cancelled = $registration->status === RegistrationStatus::Cancelled;

        /** @var Collection<int, StudentDocument> $documents */
        $documents = StudentDocument::query()
            ->with('currentVersion')
            ->where('registration_id', $registration->id)
            ->get()
            ->keyBy('document_type_id');

        $types = $this->progress->applicableTypes($registration);
        $known = $types->map(static fn (DocumentType $type): int => $type->id)->all();
        $extra = $documents->keys()->diff($known)->values();

        if ($extra->isNotEmpty()) {
            $types = $types->concat(DocumentType::query()->withTrashed()->whereKey($extra->all())->ordered()->get());
        }

        $earlier = $this->progress->acceptedEarlier($registration);
        $names = $this->userNames($documents);
        $editable = $canVerify && ! $cancelled;
        $rows = [];

        foreach ($types as $type) {
            $document = $documents->get($type->id);
            $rows[] = $this->row($registration, $type, $document, $names, in_array($type->id, $earlier, true), $editable, $canView);
        }

        $hasReceived = $documents->contains(static fn (StudentDocument $document): bool => $document->received_at !== null);

        return [
            'registrationId' => $registration->id,
            'cancelled' => $cancelled,
            'documents' => $rows,
            'permissions' => ['verify' => $canVerify, 'view' => $canView],
            'receiptUrl' => $canVerify && $hasReceived ? route('antrean-berkas.tanda-terima', ['registration' => $registration->id], absolute: false) : null,
        ];
    }

    /**
     * A short-lived link that streams one version to staff (signed, checked again for permission).
     */
    public static function previewUrl(StudentDocumentVersion $version): string
    {
        return URL::temporarySignedRoute('antrean-berkas.lihat', now()->addMinutes(UploadService::PREVIEW_MINUTES), ['version' => $version->id], absolute: false);
    }

    /**
     * @param  array<int, string>  $names
     * @return DocumentRow
     */
    private function row(Registration $registration, DocumentType $type, ?StudentDocument $document, array $names, bool $acceptedEarlier, bool $editable, bool $canView): array
    {
        $version = $document?->currentVersion;
        $usable = $editable && $type->is_active && ! $type->trashed();
        $upload = $type->kind === DocumentKind::Upload;
        $params = ['registration' => $registration->id, 'documentType' => $type->id];

        return [
            'typeId' => $type->id,
            'code' => $type->code,
            'name' => $type->name,
            'kind' => $type->kind->value,
            'required' => $type->is_required,
            'mayFollow' => $type->may_follow,
            'due' => $this->progress->due($type, $registration)->value,
            'status' => ($document->status ?? StudentDocumentStatus::Belum)->value,
            'acceptedEarlier' => $acceptedEarlier,
            'file' => $version instanceof StudentDocumentVersion ? [
                'name' => $version->original_name,
                'size' => $version->size_bytes,
                'mime' => $version->mime,
                'uploadedAt' => $this->iso($version->created_at),
                'uploadedBy' => $version->uploaded_by === null ? null : ($names[$version->uploaded_by] ?? null),
                'previewUrl' => $canView ? self::previewUrl($version) : null,
            ] : null,
            'verifiedAt' => $this->iso($document?->verified_at),
            'verifiedBy' => $document?->verified_by === null ? null : ($names[$document->verified_by] ?? null),
            'note' => $document?->note,
            'receivedAt' => $this->iso($document?->received_at),
            'receivedBy' => $document?->received_by === null ? null : ($names[$document->received_by] ?? null),
            'receiptNote' => $document?->receipt_note,
            'accept' => [
                'extensions' => array_values(array_intersect($type->extensionList(), DocumentType::ALLOWED_EXTENSIONS)),
                'maxSizeKb' => $type->max_size_kb,
            ],
            'urls' => [
                'verify' => $usable && $upload && $version instanceof StudentDocumentVersion
                    ? route('antrean-berkas.periksa', $params, absolute: false) : null,
                'receive' => $usable && ! $upload && $document?->status !== StudentDocumentStatus::Diterima
                    ? route('antrean-berkas.terima', $params, absolute: false) : null,
                'replace' => $usable && $upload ? route('antrean-berkas.ganti', $params, absolute: false) : null,
            ],
        ];
    }

    /**
     * Names of the staff who checked, received or uploaded something, by id.
     *
     * @param  Collection<int, StudentDocument>  $documents
     * @return array<int, string>
     */
    private function userNames(Collection $documents): array
    {
        $ids = $documents->flatMap(static fn (StudentDocument $document): array => [
            $document->verified_by,
            $document->received_by,
            $document->currentVersion?->uploaded_by,
        ])->filter()->unique()->values()->all();

        if ($ids === []) {
            return [];
        }

        /** @var array<int, string> $names */
        $names = User::query()->whereKey($ids)->pluck('name', 'id')->all();

        return $names;
    }

    private function iso(?CarbonInterface $date): ?string
    {
        return $date?->toIso8601String();
    }
}
