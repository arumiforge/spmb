<?php

declare(strict_types=1);

namespace App\Pdf\Drivers;

use App\Pdf\Contracts\EngineSettings;
use App\Pdf\Contracts\PdfDriver;
use App\Pdf\Engine;
use App\Pdf\Exceptions\PdfEngineFailed;
use App\Pdf\PdfDocument;
use App\Pdf\PdfHtml;
use App\Pdf\PdfOutput;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\PendingRequest;
use Throwable;

/**
 * Renders with Gotenberg's Chromium route (D-170, D-194). The HTML goes as `index.html` with the four DejaVu Sans
 * files beside it, so the `@font-face` rules of base.css resolve inside Gotenberg. Paper size and margins are sent
 * as form fields in inches; the `@page` rule of the layout wins (`preferCssPageSize`). Exception messages never
 * carry document data. The URL is read per call (`platform.pdf.gotenberg_url`, EngineSettings). Holds no state between
 * calls (Octane).
 */
final readonly class GotenbergDriver implements PdfDriver
{
    public const string ROUTE = '/forms/chromium/convert/html';

    private const float MILLIMETRES_PER_INCH = 25.4;

    public function __construct(private Factory $http, private Repository $config, private EngineSettings $settings) {}

    public function engine(): Engine
    {
        return Engine::Gotenberg;
    }

    public function render(PdfDocument $document, string $html): PdfOutput
    {
        $url = rtrim($this->settings->gotenbergUrl(), '/');

        if ($url === '') {
            throw PdfEngineFailed::because($this->engine(), 'no Gotenberg URL configured');
        }

        try {
            $response = $this->request($html)->post($url.self::ROUTE, $this->fields($document));
        } catch (ConnectionException $exception) {
            throw PdfEngineFailed::because($this->engine(), 'could not connect or timed out', $exception);
        } catch (Throwable $exception) {
            throw PdfEngineFailed::because($this->engine(), 'request failed ('.$exception::class.')', $exception);
        }

        if (! $response->successful()) {
            throw PdfEngineFailed::because($this->engine(), 'HTTP '.$response->status());
        }

        $body = $response->body();

        if (! str_starts_with($body, '%PDF-')) {
            throw PdfEngineFailed::because($this->engine(), 'the response is not a PDF');
        }

        return new PdfOutput($this->engine(), $body, $document->filename);
    }

    /** The HTML with `url("fonts/X.ttf")` pointing at the bare file name Gotenberg receives beside index.html. */
    public static function withLocalFonts(string $html): string
    {
        return (string) preg_replace('/url\(\s*(["\']?)fonts\//', 'url($1', $html);
    }

    private function request(string $html): PendingRequest
    {
        $request = $this->http
            ->timeout($this->config->integer('pdf.gotenberg.timeout', 30))
            ->connectTimeout($this->config->integer('pdf.gotenberg.connect_timeout', 3))
            ->accept('application/pdf')
            ->asMultipart()
            ->attach('files', self::withLocalFonts($html), 'index.html', ['Content-Type' => 'text/html; charset=utf-8']);

        foreach (PdfHtml::fonts() as $name => $path) {
            $request->attach('files', (string) file_get_contents($path), $name, ['Content-Type' => 'font/ttf']);
        }

        return $request;
    }

    /**
     * @return array<string, string>
     */
    private function fields(PdfDocument $document): array
    {
        $options = $document->options;
        [$width, $height] = $options->pageMillimetres();

        return [
            'paperWidth' => $this->inches($width),
            'paperHeight' => $this->inches($height),
            'marginTop' => $this->inches($options->marginTop),
            'marginRight' => $this->inches($options->marginRight),
            'marginBottom' => $this->inches($options->marginBottom),
            'marginLeft' => $this->inches($options->marginLeft),
            'preferCssPageSize' => 'true',
            'printBackground' => 'true',
        ];
    }

    private function inches(float $millimetres): string
    {
        return rtrim(rtrim(number_format($millimetres / self::MILLIMETRES_PER_INCH, 4, '.', ''), '0'), '.');
    }
}
