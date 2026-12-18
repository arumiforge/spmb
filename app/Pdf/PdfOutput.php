<?php

declare(strict_types=1);

namespace App\Pdf;

/**
 * What an engine produced. For the server engines `content` holds the PDF bytes; for the browser engine it holds
 * the HTML page that renders the PDF on the viewer's device (BrowserDriver), and `isPdf()` is false.
 */
final readonly class PdfOutput
{
    /**
     * @param  list<Engine>  $failed  engines tried before this one, in order (fallback chain)
     */
    public function __construct(
        public Engine $engine,
        public string $content,
        public string $filename,
        public array $failed = [],
    ) {}

    public function isPdf(): bool
    {
        return $this->engine->rendersOnServer();
    }

    public function sha256(): string
    {
        return hash('sha256', $this->content);
    }
}
