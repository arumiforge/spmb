<?php

declare(strict_types=1);

namespace App\Pdf\Archive;

use App\Pdf\Contracts\PdfRenderer;
use App\Pdf\Exceptions\PdfEngineFailed;
use App\Pdf\PdfContext;
use App\Pdf\PdfDocument;
use App\Platform\Audit\Contracts\AuditActorResolver;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Filesystem\Factory as FilesystemFactory;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Database\ConnectionResolverInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Throwable;

/**
 * Stores archived PDF proofs (D-170, D-196): renders the document on a server engine (PdfContext::Archive never
 * picks the browser), writes the bytes to the current school's archive disk under a random token and records the
 * engine, size and SHA-256 in the school database. `verify()` recomputes the SHA-256 from storage.
 *
 * Paths look like `<directory>/<document type>/<year>/<month>/<40 random characters>.pdf`; they never carry NIK,
 * NISN or names. Holds no state between calls (Octane): the disk is resolved on every call, after the school
 * switch has set its root.
 */
final readonly class PdfArchiver
{
    public const string CONNECTION = 'tenant';

    /** Length of `pdf_archive.created_by`. */
    public const int CREATED_BY_LENGTH = 64;

    public function __construct(
        private PdfRenderer $renderer,
        private FilesystemFactory $filesystems,
        private ConnectionResolverInterface $databases,
        private Repository $config,
        private AuditActorResolver $actors,
    ) {}

    /**
     * @param  Model|array{type: string, id: int|string}|null  $subject  what the proof is about (a model, or its
     *                                                                   morph type and key), if anything
     * @param  string|null  $createdBy  who made it, as an AuditActor::key() (`user:12`, `guest`, `console:<command>`;
     *                                  D-214); default: the current audit actor
     *
     * @throws PdfEngineFailed when no server engine could render the document
     */
    public function archive(PdfDocument $document, Model|array|null $subject = null, ?string $createdBy = null): PdfArchive
    {
        $this->assertDocumentType($document->type);

        $output = $this->renderer->render($document, PdfContext::Archive);

        if (! $output->isPdf()) {
            throw new PdfEngineFailed($output->engine, sprintf('Archived PDFs need a server engine, got %s.', $output->engine->value));
        }

        [$subjectType, $subjectId] = $this->subject($subject);
        $createdBy ??= Str::limit($this->actors->current()->key(), self::CREATED_BY_LENGTH, '');
        $disk = $this->disk();
        $path = $this->newPath($document->type);

        $disk->put($path, $output->content);

        try {
            return $this->databases->connection(self::CONNECTION)->transaction(
                static fn (): PdfArchive => PdfArchive::query()->create([
                    'document_type' => $document->type,
                    'subject_type' => $subjectType,
                    'subject_id' => $subjectId,
                    'engine' => $output->engine,
                    'sha256' => $output->sha256(),
                    'path' => $path,
                    'size' => strlen($output->content),
                    'created_by' => $createdBy,
                ]),
            );
        } catch (Throwable $exception) {
            $disk->delete($path);

            throw $exception;
        }
    }

    /**
     * True when the stored file still exists and its SHA-256 matches the recorded one.
     */
    public function verify(PdfArchive $archive): bool
    {
        $disk = $this->disk();

        if (! $disk->exists($archive->path)) {
            return false;
        }

        $stream = $disk->readStream($archive->path);

        if (! is_resource($stream)) {
            return false;
        }

        try {
            $context = hash_init('sha256');
            hash_update_stream($context, $stream);

            return hash_equals($archive->sha256, hash_final($context));
        } finally {
            fclose($stream);
        }
    }

    public function disk(): Filesystem
    {
        $disk = $this->config->get('pdf.archive.disk', 'school');

        return $this->filesystems->disk(is_string($disk) ? $disk : 'school');
    }

    private function newPath(string $documentType): string
    {
        $directory = $this->config->get('pdf.archive.directory', 'pdf-arsip');
        $now = CarbonImmutable::now();

        return sprintf(
            '%s/%s/%s/%s/%s.pdf',
            trim(is_string($directory) ? $directory : 'pdf-arsip', '/'),
            $documentType,
            $now->format('Y'),
            $now->format('m'),
            Str::random(40),
        );
    }

    /**
     * @param  Model|array{type: string, id: int|string}|null  $subject
     * @return array{0: string|null, 1: string|null}
     */
    private function subject(Model|array|null $subject): array
    {
        if ($subject === null) {
            return [null, null];
        }

        if ($subject instanceof Model) {
            $key = $subject->getKey();

            if (! is_int($key) && ! is_string($key)) {
                throw new InvalidArgumentException('The archived PDF subject must be a saved model.');
            }

            return [$subject->getMorphClass(), (string) $key];
        }

        return [$subject['type'], (string) $subject['id']];
    }

    /**
     * The document type becomes a folder name, so it must be a plain code (`proof`, `card`, …).
     */
    private function assertDocumentType(string $type): void
    {
        if (preg_match('/^[a-z0-9][a-z0-9_-]{0,63}$/', $type) !== 1) {
            throw new InvalidArgumentException(sprintf('Invalid PDF document type [%s].', $type));
        }
    }
}
