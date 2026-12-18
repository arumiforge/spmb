<?php

declare(strict_types=1);

namespace App\Pdf\Archive;

use App\Pdf\Engine;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Connection;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use LogicException;
use Override;

/**
 * An archived PDF proof in the school database (D-170, D-196): the stored file's path on the school disk, the server
 * engine that rendered it and its SHA-256. Rows are immutable (no updated_at; an update throws). Written only by
 * PdfArchiver.
 *
 * @property int $id
 * @property string $document_type
 * @property string|null $subject_type
 * @property string|null $subject_id
 * @property Engine $engine
 * @property string $sha256
 * @property string $path path on the archive disk, under a random token (never personal data)
 * @property int $size bytes
 * @property string|null $created_by
 * @property CarbonImmutable|null $created_at
 */
#[Connection('tenant')]
#[Table(name: 'pdf_archive')]
#[Fillable(['document_type', 'subject_type', 'subject_id', 'engine', 'sha256', 'path', 'size', 'created_by'])]
final class PdfArchive extends Model
{
    public const null UPDATED_AT = null;

    #[Override]
    protected static function booted(): void
    {
        self::updating(static function (): never {
            throw new LogicException('Archived PDF rows are immutable.');
        });
    }

    /**
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'engine' => Engine::class,
            'size' => 'integer',
            'created_at' => 'immutable_datetime',
        ];
    }
}
