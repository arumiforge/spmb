<?php

declare(strict_types=1);

namespace Tests\Feature\Pdf\Support;

use App\Pdf\Contracts\PdfDriver;
use App\Pdf\Engine;
use App\Pdf\Exceptions\PdfEngineFailed;
use App\Pdf\PdfDocument;
use App\Pdf\PdfManager;
use App\Pdf\PdfOutput;

/**
 * A PDF engine for tests: returns a tiny valid PDF (or, for the browser engine, an HTML page) or fails with
 * PdfEngineFailed, and counts its calls. `bind()` puts fakes in the container in place of the real drivers
 * (PdfManager::DRIVERS).
 */
final class FakePdfDriver implements PdfDriver
{
    public int $calls = 0;

    public function __construct(
        private readonly Engine $engine,
        private readonly bool $fails = false,
    ) {}

    /**
     * Binds a fake for every engine; the engines in `$failing` throw.
     *
     * @param  list<Engine>  $failing
     * @return array<string, self> keyed by engine value
     */
    public static function bind(array $failing = []): array
    {
        $fakes = [];

        foreach (PdfManager::DRIVERS as $value => $class) {
            $engine = Engine::from($value);
            $fakes[$value] = new self($engine, in_array($engine, $failing, true));
            app()->instance($class, $fakes[$value]);
        }

        return $fakes;
    }

    public static function pdf(string $marker = 'fake'): string
    {
        return "%PDF-1.4\n1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj\n"
            ."2 0 obj << /Type /Pages /Kids [] /Count 0 >> endobj\n"
            ."% {$marker}\ntrailer << /Root 1 0 R >>\n%%EOF\n";
    }

    public function engine(): Engine
    {
        return $this->engine;
    }

    public function render(PdfDocument $document, string $html): PdfOutput
    {
        $this->calls++;

        if ($this->fails) {
            throw PdfEngineFailed::because($this->engine, 'fake engine is down');
        }

        $content = $this->engine->rendersOnServer() ? self::pdf($this->engine->value) : '<html>'.$this->engine->value.'</html>';

        return new PdfOutput($this->engine, $content, $document->filename);
    }
}
