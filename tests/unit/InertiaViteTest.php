<?php

declare(strict_types=1);

use App\Libraries\Inertia\Vite;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Vite manifest helper of the Inertia adapter (D-132): tags, dev server and asset version.
 *
 * @internal
 */
final class InertiaViteTest extends CIUnitTestCase
{
    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dir = sys_get_temp_dir() . '/spmb-vite-' . bin2hex(random_bytes(4));
        mkdir($this->dir . '/.vite', 0777, true);
    }

    protected function tearDown(): void
    {
        foreach (['/.vite/manifest.json', '/hot'] as $file) {
            @unlink($this->dir . $file);
        }
        @rmdir($this->dir . '/.vite');
        @rmdir($this->dir);
        parent::tearDown();
    }

    private function writeManifest(): void
    {
        file_put_contents($this->dir . '/.vite/manifest.json', json_encode([
            'resources/js/app.tsx' => [
                'file'    => 'assets/app-abc.js',
                'isEntry' => true,
                'imports' => ['_vendor.js'],
                'css'     => ['assets/app-abc.css'],
            ],
            '_vendor.js' => ['file' => 'assets/vendor-def.js', 'css' => ['assets/vendor-def.css'], 'imports' => ['resources/js/app.tsx']],
        ]));
    }

    public function testTagsFromTheManifest(): void
    {
        $this->writeManifest();
        $tags = (new Vite($this->dir, 'build'))->tags('resources/js/app.tsx');

        $this->assertStringContainsString('<link rel="stylesheet" href="' . base_url('build/assets/app-abc.css') . '">', $tags);
        $this->assertStringContainsString('<link rel="stylesheet" href="' . base_url('build/assets/vendor-def.css') . '">', $tags);
        $this->assertStringContainsString('<link rel="modulepreload" href="' . base_url('build/assets/vendor-def.js') . '">', $tags);
        $this->assertStringContainsString('<script type="module" src="' . base_url('build/assets/app-abc.js') . '"></script>', $tags);
        // Styles first, the entry script last; no preload for the entry itself, cycles are followed once.
        $this->assertLessThan(strpos($tags, '<script'), strpos($tags, 'stylesheet'));
        $this->assertSame(1, substr_count($tags, 'app-abc.js'));
    }

    public function testUnknownEntryFails(): void
    {
        $this->writeManifest();
        $this->expectException(RuntimeException::class);
        (new Vite($this->dir))->tags('resources/js/missing.tsx');
    }

    public function testMissingManifestLeavesAHint(): void
    {
        $vite = new Vite($this->dir);

        $this->assertStringContainsString('run npm run build', $vite->tags('resources/js/app.tsx'));
        $this->assertSame('', $vite->version());
    }

    public function testVersionChangesWithTheBuild(): void
    {
        $this->writeManifest();
        $vite  = new Vite($this->dir);
        $first = $vite->version();

        file_put_contents($this->dir . '/.vite/manifest.json', '{}');

        $this->assertSame(32, strlen($first));
        $this->assertNotSame($first, $vite->version());
    }

    public function testDevServerTags(): void
    {
        $this->writeManifest();
        file_put_contents($this->dir . '/hot', "http://127.0.0.1:5173\n");
        $vite = new Vite($this->dir);
        $tags = $vite->tags('resources/js/app.tsx');

        $this->assertSame('hot', $vite->version());
        $this->assertStringContainsString('<script type="module" src="http://127.0.0.1:5173/@vite/client"></script>', $tags);
        $this->assertStringContainsString('<script type="module" src="http://127.0.0.1:5173/resources/js/app.tsx"></script>', $tags);
        $this->assertStringContainsString('/@react-refresh', $tags);
        $this->assertStringNotContainsString('app-abc', $tags);
    }
}
