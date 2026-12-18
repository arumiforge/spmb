<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Checklist\Items;

use App\Modules\Pengaturan\Models\DocumentType;

/** At least one active document type applicants hand in. */
final class DocumentsItem extends PengaturanItem
{
    public function key(): string
    {
        return 'documents';
    }

    public function permission(): string
    {
        return 'pengaturan.pendaftaran';
    }

    public function route(): string
    {
        return 'pengaturan.jenis-dokumen';
    }

    public function done(): bool
    {
        return DocumentType::query()->active()->exists();
    }
}
