<?php

declare(strict_types=1);

namespace App\Modules\Berkas\Staff\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Berkas\Enums\StudentDocumentStatus;
use App\Modules\Berkas\Models\StudentDocument;
use App\Modules\Berkas\Models\StudentDocumentVersion;
use App\Modules\Berkas\Staff\BerkasCopy;
use App\Modules\Berkas\Staff\BerkasReceiptPdf;
use App\Modules\Berkas\Staff\DocumentProgressCalculator;
use App\Modules\Berkas\Staff\DocumentQueue;
use App\Modules\Berkas\Staff\RegistrationDocumentsData;
use App\Modules\Berkas\Staff\StaffDocumentActions;
use App\Modules\Berkas\Uploads\UploadService;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\DocumentType;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Pdf\Contracts\PdfRenderer;
use App\Pdf\PdfContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * Berkas for staff (D-253): the queue (`antrean-berkas`), the checks and paper receipts of one registration's
 * documents, staff replacements, the staff-only file stream and the paper-document receipt PDF.
 */
final class AntreanBerkasController extends Controller
{
    public function index(Request $request, DocumentQueue $queue, RegistrationDocumentsData $panel): Response
    {
        $open = $request->integer('buka');
        $registration = $open > 0 ? Registration::query()->with('student')->find($open) : null;
        $year = AcademicYear::current();

        return Inertia::render('Berkas/Staf/Antrean', [
            'title' => BerkasCopy::get('title'),
            'description' => BerkasCopy::get('intro'),
            'breadcrumbs' => [['label' => BerkasCopy::get('title')]],
            'registrations' => $queue->result($request),
            'typeOptions' => DocumentType::query()->active()->ordered()->get()
                ->map(static fn (DocumentType $type): array => ['value' => (string) $type->id, 'label' => $type->name])->values()->all(),
            'waveOptions' => RegistrationWave::query()
                ->when($year instanceof AcademicYear, static fn ($query) => $query->where('academic_year_id', $year?->id))
                ->ordered()->get()
                ->map(static fn (RegistrationWave $wave): array => ['value' => (string) $wave->id, 'label' => $wave->name])->values()->all(),
            'statusOptions' => array_map(
                static fn (string $status): array => ['value' => $status, 'label' => BerkasCopy::get('status.'.$status)],
                DocumentQueue::STATUSES,
            ),
            'opened' => $registration instanceof Registration ? [
                'id' => $registration->id,
                'number' => $registration->registration_number,
                'name' => $registration->student->full_name ?? '',
                'documentStatus' => $registration->document_status->value,
                'panel' => $panel->for($registration, $this->user($request)),
            ] : null,
        ]);
    }

    public function verify(Request $request, Registration $registration, DocumentType $documentType, StaffDocumentActions $actions): RedirectResponse
    {
        $this->assertApplies($registration, $documentType);
        $validated = $request->validate([
            'verdict' => ['required', Rule::in([StudentDocumentStatus::Diterima->value, StudentDocumentStatus::Ditolak->value, StudentDocumentStatus::PerluDiperbaiki->value])],
            'note' => ['nullable', 'string', 'max:1000'],
        ], ['verdict.required' => BerkasCopy::get('errors.verdict'), 'verdict.in' => BerkasCopy::get('errors.verdict')]);

        $verdict = StudentDocumentStatus::from($request->string('verdict')->toString());
        $note = isset($validated['note']) && is_string($validated['note']) ? $validated['note'] : null;
        $actions->verify($registration, $documentType, $verdict, $note, $this->user($request));
        Inertia::flash('success', BerkasCopy::get('flash.'.$verdict->value, ['name' => $documentType->name]));

        return $this->back($registration);
    }

    public function receive(Request $request, Registration $registration, DocumentType $documentType, StaffDocumentActions $actions): RedirectResponse
    {
        $this->assertApplies($registration, $documentType);
        $validated = $request->validate(['receipt_note' => ['nullable', 'string', 'max:500']]);
        $note = isset($validated['receipt_note']) && is_string($validated['receipt_note']) ? $validated['receipt_note'] : null;
        $actions->receive($registration, $documentType, $note, $this->user($request));
        Inertia::flash('success', BerkasCopy::get('flash.received', ['name' => $documentType->name]));

        return $this->back($registration);
    }

    public function replace(Request $request, Registration $registration, DocumentType $documentType, StaffDocumentActions $actions): RedirectResponse
    {
        $this->assertApplies($registration, $documentType);
        $request->validate(['file' => ['required', 'file']], ['file.required' => BerkasCopy::get('errors.file'), 'file.file' => BerkasCopy::get('errors.file')]);
        $file = $request->file('file');
        abort_unless($file instanceof UploadedFile, 422);
        $actions->replace($registration, $documentType, $file, $this->user($request));
        Inertia::flash('success', BerkasCopy::get('flash.replaced', ['name' => $documentType->name]));

        return $this->back($registration);
    }

    /**
     * Streams one version from the school's disk: signed and short-lived, and only for staff who may see documents.
     */
    public function file(Request $request, StudentDocumentVersion $version, UploadService $uploads): HttpResponse
    {
        abort_unless(Gate::forUser($this->user($request))->any(['pendaftar.verifikasi', 'pendaftar.view']), 403);

        $disk = $uploads->disk();
        abort_unless($disk->exists($version->file_path), 404);

        return $disk->response($version->file_path, $version->original_name, [
            'Content-Type' => $version->mime,
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
        ], 'inline');
    }

    public function receipt(Request $request, Registration $registration, BerkasReceiptPdf $receipt, PdfRenderer $renderer): HttpResponse
    {
        $output = $renderer->render($receipt->document($registration, $this->user($request)), PdfContext::Download);

        if (! $output->isPdf()) {
            return response($output->content, 200, [
                'Content-Type' => 'text/html; charset=UTF-8',
                'Cache-Control' => 'private, no-store',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        return response($output->content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => sprintf('inline; filename="%s"', $output->filename),
            'Content-Length' => (string) strlen($output->content),
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * A document type applies when it is due for the registration's method or the registration already has one.
     */
    private function assertApplies(Registration $registration, DocumentType $type): void
    {
        $applies = resolve(DocumentProgressCalculator::class)->applicableTypes($registration)->contains('id', $type->id)
            || StudentDocument::query()->where('registration_id', $registration->id)->where('document_type_id', $type->id)->exists();

        abort_unless($applies, 404);
    }

    private function back(Registration $registration): RedirectResponse
    {
        return back(fallback: route('antrean-berkas', ['buka' => $registration->id], absolute: false));
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
