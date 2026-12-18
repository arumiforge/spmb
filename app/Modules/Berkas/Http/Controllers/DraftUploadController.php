<?php

declare(strict_types=1);

namespace App\Modules\Berkas\Http\Controllers;

use App\Modules\Berkas\Models\UploadDraft;
use App\Modules\Berkas\Uploads\UploadRefused;
use App\Modules\Berkas\Uploads\UploadService;
use App\Modules\Pendaftaran\Drafts\DraftSession;
use App\Modules\Pendaftaran\Models\RegistrationDraft;
use App\Modules\Pengaturan\Models\DocumentType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Uploads of the public registration form (D-241, D-244), JSON. Every action works only on the draft of the
 * applicant's own session (DraftSession): without one, uploading and deleting answer 409 with a friendly message;
 * an upload of another draft is 404. Looking at a file also needs a signed link (UploadService::previewUrl()).
 *
 * DraftSession and UploadService are injected per action, not in the constructor: the controller is built before the
 * `school` middleware runs, and the session store (and the school's settings) only exist once a school is current.
 * For the same reason the ids are looked up here, not by route model binding: bindings run before `school`, so on a
 * host without a school they would reach for the tenant connection.
 */
final readonly class DraftUploadController
{
    public const int UPLOADS_PER_MINUTE = 20;

    public const int CHANGES_PER_MINUTE = 30;

    public const int VIEWS_PER_MINUTE = 60;

    public function store(Request $request, string $documentType, DraftSession $drafts, UploadService $uploads): JsonResponse
    {
        $type = DocumentType::query()->find((int) $documentType);
        $draft = $drafts->current();

        if (! $draft instanceof RegistrationDraft) {
            return $this->noDraft();
        }

        abort_unless($type instanceof DocumentType && UploadService::acceptsUploads($type), 404);

        $request->validate(['file' => ['required', 'file']], [
            'file.required' => $this->text('required'),
            'file.file' => $this->text('required'),
            'file.uploaded' => $this->text('failed'),
        ]);

        $file = $request->file('file');
        assert($file instanceof UploadedFile);

        try {
            $upload = $uploads->storeDraftUpload($draft, $type, $file);
        } catch (UploadRefused $refused) {
            throw ValidationException::withMessages(['file' => $refused->getMessage()]);
        }

        $drafts->touch($draft);

        return new JsonResponse($uploads->present($upload), 201);
    }

    public function destroy(string $uploadDraft, DraftSession $drafts, UploadService $uploads): JsonResponse|Response
    {
        $draft = $drafts->current();

        if (! $draft instanceof RegistrationDraft) {
            return $this->noDraft();
        }

        $upload = $this->upload($uploadDraft, $draft);
        abort_unless($upload instanceof UploadDraft, 404);

        $uploads->deleteDraftUpload($upload);
        $drafts->touch($draft);

        return response()->noContent();
    }

    public function show(string $uploadDraft, DraftSession $drafts, UploadService $uploads): StreamedResponse
    {
        $draft = $drafts->current();
        $upload = $draft instanceof RegistrationDraft ? $this->upload($uploadDraft, $draft) : null;
        $disk = $uploads->disk();

        abort_unless($upload instanceof UploadDraft && $disk->exists($upload->file_path), 404);

        return $disk->response($upload->file_path, $upload->original_name, [
            'Content-Type' => $upload->mime,
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * The upload with this id, if it belongs to the session's draft.
     */
    private function upload(string $id, RegistrationDraft $draft): ?UploadDraft
    {
        return UploadDraft::query()->whereKey((int) $id)->where('registration_draft_id', $draft->id)->first();
    }

    private function noDraft(): JsonResponse
    {
        return new JsonResponse(['message' => $this->text('noDraft')], 409);
    }

    private function text(string $key): string
    {
        $line = __('Berkas.'.$key);

        return is_string($line) ? $line : 'Berkas.'.$key;
    }
}
