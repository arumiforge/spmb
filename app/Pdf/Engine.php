<?php

declare(strict_types=1);

namespace App\Pdf;

/**
 * The three PDF engines of D-170. Gotenberg and mPDF render on the server; the browser engine renders on the
 * viewer's device with pdfmake + html-to-pdfmake.
 */
enum Engine: string
{
    case Gotenberg = 'gotenberg';
    case Mpdf = 'mpdf';
    case Browser = 'browser';

    public function rendersOnServer(): bool
    {
        return $this !== self::Browser;
    }

    public function label(): string
    {
        return match ($this) {
            self::Gotenberg => 'Gotenberg (Chromium)',
            self::Mpdf => 'mPDF',
            self::Browser => 'Peramban (pdfmake)',
        };
    }
}
