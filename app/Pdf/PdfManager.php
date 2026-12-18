<?php

declare(strict_types=1);

namespace App\Pdf;

use App\Pdf\Contracts\PdfDriver;
use App\Pdf\Contracts\PdfRenderer;
use App\Pdf\Drivers\BrowserDriver;
use App\Pdf\Drivers\GotenbergDriver;
use App\Pdf\Drivers\MpdfDriver;
use App\Pdf\Exceptions\PdfEngineFailed;
use Illuminate\Contracts\Container\Container;
use Psr\Log\LoggerInterface;

/**
 * The PdfRenderer modules use (D-170, D-194): resolves the engine chain, renders the HTML once and walks the chain
 * until an engine succeeds. Each failure is logged with the document type and engine (no document data).
 * Holds no state between calls (Octane).
 */
final readonly class PdfManager implements PdfRenderer
{
    /** @var array<string, class-string<PdfDriver>> */
    public const array DRIVERS = [
        'gotenberg' => GotenbergDriver::class,
        'mpdf' => MpdfDriver::class,
        'browser' => BrowserDriver::class,
    ];

    public function __construct(
        private Container $container,
        private EngineResolver $resolver,
        private PdfHtml $html,
        private LoggerInterface $log,
    ) {}

    public function render(PdfDocument $document, PdfContext $context = PdfContext::Download): PdfOutput
    {
        $chain = $this->resolver->chain($document->type, $context);

        if ($chain === []) {
            throw new PdfEngineFailed(null, sprintf('No PDF engine allowed for %s (%s).', $document->type, $context->value));
        }

        $html = $this->html->render($document);
        $failed = [];
        $last = null;

        foreach ($chain as $engine) {
            try {
                $output = $this->driver($engine)->render($document, $html);

                return $failed === [] ? $output : new PdfOutput($output->engine, $output->content, $output->filename, $failed);
            } catch (PdfEngineFailed $exception) {
                $failed[] = $engine;
                $last = $exception;
                $this->log->warning('PDF engine failed, trying the next one.', [
                    'document_type' => $document->type,
                    'engine' => $engine->value,
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        throw new PdfEngineFailed(null, sprintf(
            'Every PDF engine failed for %s: %s.',
            $document->type,
            implode(', ', array_map(static fn (Engine $engine): string => $engine->value, $failed)),
        ), $last);
    }

    public function driver(Engine $engine): PdfDriver
    {
        $driver = $this->container->make(self::DRIVERS[$engine->value]);
        assert($driver instanceof PdfDriver);

        return $driver;
    }
}
