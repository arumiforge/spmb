<?php

declare(strict_types=1);

namespace App\Modules\Situs\Http\Controllers;

use Illuminate\Http\Response;

/**
 * robots.txt of the school host (`situs.robots`; D-149, D-235). Placeholder until wave 1.
 */
final class RobotsController
{
    public function __invoke(): Response
    {
        $body = "User-agent: *\nAllow: /\nSitemap: ".route('situs.sitemap')."\n";

        return response($body, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
