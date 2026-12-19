<?php

declare(strict_types=1);

namespace App\Central\Billing\Documents;

use Symfony\Component\HttpFoundation\Response;

/**
 * An archived billing PDF read back from the school's archive (D-233): its bytes and the download name.
 */
final readonly class BillingPdf
{
    public function __construct(
        public string $content,
        public string $filename,
    ) {}

    public function download(): Response
    {
        return response($this->content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => sprintf('attachment; filename="%s"', $this->filename),
            'Content-Length' => (string) strlen($this->content),
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
