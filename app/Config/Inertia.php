<?php

declare(strict_types=1);

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Inertia adapter settings (D-132, D-142). Server-side rendering of public pages goes through the
 * `spmb-ssr` Node service (docs/overhaul-plan.md 1.5); it is off unless the environment switches it on:
 *
 *   inertia.ssr.enabled = true
 *   inertia.ssr.url     = http://spmb-ssr:13714/render
 *   inertia.ssr.timeout = 1.5
 *
 * Only pages that ask for it (`Inertia::render(…, ssr: true)`) are rendered on the server; when the
 * service is off, slow or broken, the page renders in the browser as before (never a 500).
 */
class Inertia extends BaseConfig
{
    /**
     * @var array{enabled: bool, url: string, timeout: float}
     */
    public array $ssr = [
        'enabled' => false,
        'url'     => 'http://spmb-ssr:13714/render',
        'timeout' => 1.5,
    ];
}
