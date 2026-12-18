<?php

declare(strict_types=1);

namespace App\Pdf;

/**
 * Why a PDF is made. Only a single on-screen download may use the browser engine; bulk runs, email attachments and
 * archived proofs always render on the server (D-170).
 */
enum PdfContext: string
{
    case Download = 'download';
    case Bulk = 'bulk';
    case Email = 'email';
    case Archive = 'archive';

    public function allows(Engine $engine): bool
    {
        return $engine->rendersOnServer() || $this === self::Download;
    }
}
