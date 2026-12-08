<?php

declare(strict_types=1);

namespace Tests\Support\Inertia;

use App\Controllers\BaseController;
use App\Libraries\Inertia\Inertia;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Routes for the adapter tests (tests/feature/InertiaAdapterTest.php), registered with withRoutes().
 */
class InertiaTestController extends BaseController
{
    /**
     * @var array<string, int> How often each lazy prop was evaluated
     */
    public static array $calls = [];

    public function page(): ResponseInterface
    {
        return Inertia::render('Test/Page', [
            'plain'  => 'nilai',
            'nested' => ['inner' => static fn (): string => 'dalam'],
            'lazy'   => static function (): string {
                self::$calls['lazy'] = (self::$calls['lazy'] ?? 0) + 1;

                return 'malas';
            },
            'optional' => Inertia::optional(static function (): string {
                self::$calls['optional'] = (self::$calls['optional'] ?? 0) + 1;

                return 'opsional';
            }),
            'always' => Inertia::always(static fn (): string => 'selalu'),
            'script' => '</script><script>alert(1)</script> & "kutip"',
        ], lang: ['App']);
    }

    public function save(): ResponseInterface
    {
        self::$calls['post'] = $this->request->getPost();

        return redirect()->to('inertia-test/page')->with('message', 'Tersimpan.');
    }

    public function away(): ResponseInterface
    {
        return Inertia::location('https://example.test/berkas.pdf');
    }
}
