<?php

declare(strict_types=1);

namespace Tests\Feature\Pdf\Support;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use PHPUnit\Framework\Assert;
use Symfony\Component\Process\ExecutableFinder;

/**
 * Runs the browser PDF engine (resources/js/pdf/render.js) in headless Chrome without a bundler or extra package:
 * a temporary HTML page loads pdfmake and html-to-pdfmake from node_modules as classic scripts, inlines render.js as
 * a module, renders the BrowserDriver payload and writes the PDF as base64 into the DOM, which `--dump-dom` prints.
 */
final class BrowserHarness
{
    private const string MARKER = 'SPMB-PDF-RESULT:';

    public static function chrome(): ?string
    {
        $configured = env('PDF_TEST_CHROME');

        if (is_string($configured) && $configured !== '') {
            return is_executable($configured) ? $configured : null;
        }

        $finder = new ExecutableFinder;

        foreach (['google-chrome', 'google-chrome-stable', 'chromium', 'chromium-browser'] as $name) {
            $path = $finder->find($name);

            if ($path !== null) {
                return $path;
            }
        }

        foreach (glob('/opt/pw-browsers/chromium-*/chrome-linux*/chrome') ?: [] as $path) {
            if (is_executable($path)) {
                return $path;
            }
        }

        return null;
    }

    /** @return list<string> files the page loads, missing until `pnpm install` ran */
    public static function scripts(): array
    {
        return [
            base_path('node_modules/pdfmake/build/pdfmake.min.js'),
            base_path('node_modules/html-to-pdfmake/browser.js'),
        ];
    }

    public static function available(): bool
    {
        return self::chrome() !== null && array_filter(self::scripts(), is_file(...)) === self::scripts();
    }

    /** Renders the JSON payload of BrowserDriver::payload() and returns the PDF bytes. */
    public static function render(string $payload): string
    {
        $chrome = self::chrome();
        Assert::assertNotNull($chrome, 'No Chrome or Chromium found (set PDF_TEST_CHROME).');

        $directory = sys_get_temp_dir().'/spmb-pdf-browser-'.bin2hex(random_bytes(6));
        File::ensureDirectoryExists($directory.'/profile');
        File::put($directory.'/page.html', self::page($payload));

        try {
            $result = Process::timeout(120)->run([
                $chrome,
                '--headless',
                '--no-sandbox',
                '--disable-gpu',
                '--disable-dev-shm-usage',
                '--no-first-run',
                '--allow-file-access-from-files',
                '--user-data-dir='.$directory.'/profile',
                '--virtual-time-budget=30000',
                '--dump-dom',
                'file://'.$directory.'/page.html',
            ]);

            $dom = $result->output();
            $found = preg_match('/<pre id="result">'.preg_quote(self::MARKER, '/').'([A-Za-z0-9+\/=]+|ERROR [^<]*)/', $dom, $match);
            Assert::assertSame(1, $found, "Chrome gave no result.\n".substr($result->errorOutput(), -2000));
            Assert::assertStringStartsNotWith('ERROR', $match[1], 'The browser engine failed: '.$match[1]);

            return (string) base64_decode($match[1], true);
        } finally {
            File::deleteDirectory($directory);
        }
    }

    private static function page(string $payload): string
    {
        $scripts = implode("\n", array_map(
            static fn (string $path): string => '<script src="file://'.$path.'"></script>',
            self::scripts(),
        ));
        $module = (string) file_get_contents(resource_path('js/pdf/render.js'));
        $marker = self::MARKER;

        return <<<HTML
            <!DOCTYPE html>
            <html lang="id">
            <head><meta charset="utf-8"><title>PDF harness</title>
            {$scripts}
            </head>
            <body>
            <pre id="result">waiting</pre>
            <script type="application/json" id="spmb-pdf">{$payload}</script>
            <script type="module">
            {$module}
            const out = document.getElementById('result');
            try {
                const payload = JSON.parse(document.getElementById('spmb-pdf').textContent);
                const pdf = await renderPdf(window.pdfMake, window.htmlToPdfmake, payload.html, payload.options, payload.fonts, window);
                out.textContent = '{$marker}' + pdf;
            } catch (error) {
                out.textContent = '{$marker}ERROR ' + String(error && error.stack ? error.stack : error);
            }
            </script>
            </body>
            </html>
            HTML;
    }
}
