<?php

declare(strict_types=1);

namespace App\Libraries\Inertia;

use RuntimeException;

/**
 * Script and style tags for Vite entries (D-132). Production reads public/build/.vite/manifest.json;
 * while `npm run dev` runs, public/build/hot holds the dev server URL and the tags point there.
 * The asset version for Inertia is a hash of the manifest, so a new build forces a full reload.
 */
class Vite
{
    /**
     * @var array<string, array<string, mixed>>|null
     */
    private ?array $manifest = null;

    public function __construct(
        private readonly string $buildPath = FCPATH . 'build',
        private readonly string $buildUrl = 'build',
    ) {
    }

    public function hotUrl(): ?string
    {
        $file = $this->buildPath . '/hot';

        return is_file($file) ? rtrim(trim((string) file_get_contents($file)), '/') : null;
    }

    public function manifestPath(): string
    {
        return $this->buildPath . '/.vite/manifest.json';
    }

    /**
     * Asset version: changes with every build; empty when nothing is built yet.
     */
    public function version(): string
    {
        if ($this->hotUrl() !== null) {
            return 'hot';
        }

        $file = $this->manifestPath();

        return is_file($file) ? (string) md5_file($file) : '';
    }

    /**
     * @param list<string>|string $entries Source paths as in vite.config.ts, e.g. 'resources/js/app.tsx'
     */
    public function tags(array|string $entries): string
    {
        $entries = (array) $entries;
        $hot     = $this->hotUrl();

        if ($hot !== null) {
            return $this->hotTags($hot, $entries);
        }

        if (! is_file($this->manifestPath())) {
            // Feature tests and fresh checkouts run without a build; the page then shows its HTML shell only.
            return "<!-- Vite manifest not found: run npm run build -->\n";
        }

        $styles   = [];
        $preloads = [];
        $scripts  = [];

        foreach ($entries as $entry) {
            $chunk = $this->chunk($entry);

            foreach ($this->collect($entry) as $key => $item) {
                foreach ($item['css'] ?? [] as $css) {
                    $styles[$css] = '<link rel="stylesheet" href="' . $this->url($css) . '">';
                }

                if ($key !== $entry) {
                    $preloads[$item['file']] = '<link rel="modulepreload" href="' . $this->url($item['file']) . '">';
                }
            }

            $scripts[] = '<script type="module" src="' . $this->url($chunk['file']) . '"></script>';
        }

        return implode("\n", [...array_values($styles), ...array_values($preloads), ...$scripts]) . "\n";
    }

    /**
     * @param list<string> $entries
     */
    private function hotTags(string $hot, array $entries): string
    {
        $tags = [
            '<script type="module">import RefreshRuntime from ' . json_encode($hot . '/@react-refresh', JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) . ';'
            . 'RefreshRuntime.injectIntoGlobalHook(window);window.$RefreshReg$ = () => {};'
            . 'window.$RefreshSig$ = () => (type) => type;window.__vite_plugin_react_preamble_installed__ = true;</script>',
            '<script type="module" src="' . esc($hot . '/@vite/client') . '"></script>',
        ];

        foreach ($entries as $entry) {
            $tags[] = '<script type="module" src="' . esc($hot . '/' . $entry) . '"></script>';
        }

        return implode("\n", $tags) . "\n";
    }

    /**
     * The entry and every chunk it imports statically, keyed by manifest key.
     *
     * @return array<string, array<string, mixed>>
     */
    private function collect(string $key, array $seen = []): array
    {
        $chunk      = $this->chunk($key);
        $seen[$key] = $chunk;

        foreach ($chunk['imports'] ?? [] as $import) {
            if (! isset($seen[$import])) {
                $seen = $this->collect($import, $seen);
            }
        }

        return $seen;
    }

    /**
     * @return array<string, mixed>
     */
    private function chunk(string $key): array
    {
        $this->manifest ??= json_decode((string) file_get_contents($this->manifestPath()), true, 512, JSON_THROW_ON_ERROR);

        if (! isset($this->manifest[$key])) {
            throw new RuntimeException("Vite entry not in the manifest: {$key}");
        }

        return $this->manifest[$key];
    }

    private function url(string $file): string
    {
        return esc(base_url($this->buildUrl . '/' . $file));
    }
}
