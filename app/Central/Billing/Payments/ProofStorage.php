<?php

declare(strict_types=1);

namespace App\Central\Billing\Payments;

use App\Central\Billing\Models\Payment;
use App\Central\Billing\Models\PaymentProof;
use App\Central\Models\School;
use App\Tenancy\Tasks\PrefixStorageTask;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Payment proofs on the school's own private storage (D-233): the `school` disk rooted at `schools/<uuid>/` while
 * the school is current, path `billing/proofs/<uuid>.<ext>`. The extension comes from the detected content type,
 * never from the uploaded name. Files are only ever read back through the billing pages, never by a public URL.
 */
final readonly class ProofStorage
{
    public const string FOLDER = 'billing/proofs';

    /** Allowed content types (detected from the bytes) and the extension they are stored with. */
    public const array TYPES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'application/pdf' => 'pdf',
    ];

    /**
     * Writes the file into the school's storage and returns the row attributes (without `payment_id`).
     *
     * @return array{school_id: string, path: string, original_name: string, mime_type: string, size_bytes: int, sha256: string}
     */
    public function put(School $school, UploadedFile $file): array
    {
        $mime = (string) $file->getMimeType();
        $extension = self::TYPES[$mime] ?? throw new RuntimeException('Proof type not allowed.');
        $name = Str::uuid()->toString().'.'.$extension;
        $contents = (string) file_get_contents($file->getRealPath());

        $this->inSchool($school, static function (Filesystem $disk) use ($name, $contents): void {
            $disk->put(self::FOLDER.'/'.$name, $contents);
        });

        return [
            'school_id' => $school->id,
            'path' => self::FOLDER.'/'.$name,
            'original_name' => Str::limit(str_replace(['/', '\\'], '-', basename($file->getClientOriginalName())), 200, ''),
            'mime_type' => $mime,
            'size_bytes' => strlen($contents),
            'sha256' => hash('sha256', $contents),
        ];
    }

    public function delete(School $school, string $path): void
    {
        $this->inSchool($school, static function (Filesystem $disk) use ($path): void {
            $disk->delete($path);
        });
    }

    /**
     * The proof's bytes from its school's storage, or null when the file is gone or no longer matches its SHA-256.
     */
    public function read(PaymentProof $proof): ?string
    {
        $school = School::query()->find($proof->school_id);

        if (! $school instanceof School || ! str_starts_with($proof->path, self::FOLDER.'/')) {
            return null;
        }

        $contents = $this->inSchool($school, static fn (Filesystem $disk): ?string => $disk->exists($proof->path) ? $disk->get($proof->path) : null);

        return is_string($contents) && hash_equals($proof->sha256, hash('sha256', $contents)) ? $contents : null;
    }

    /**
     * Saves the proof row for a payment from the attributes put() returned.
     *
     * @param  array{school_id: string, path: string, original_name: string, mime_type: string, size_bytes: int, sha256: string}  $stored
     */
    public function attach(Payment $payment, array $stored): PaymentProof
    {
        return PaymentProof::query()->create([...$stored, 'payment_id' => $payment->id, 'created_at' => now()]);
    }

    /**
     * Runs `$callback` with the school's disk (the school made current when it is not), then restores the previous
     * current school, or none.
     *
     * @template T
     *
     * @param  callable(Filesystem): T  $callback
     * @return T
     */
    private function inSchool(School $school, callable $callback): mixed
    {
        $current = School::current();

        if ($current instanceof School && $current->is($school)) {
            return $callback(Storage::disk(PrefixStorageTask::DISK));
        }

        return $school->execute(static fn (): mixed => $callback(Storage::disk(PrefixStorageTask::DISK)));
    }
}
