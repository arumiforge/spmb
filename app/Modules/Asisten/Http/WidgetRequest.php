<?php

declare(strict_types=1);

namespace App\Modules\Asisten\Http;

use App\Platform\Settings\Contracts\SchoolSettings;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guards the widget's endpoints: 404 while the widget is off, 403 for a call from another website (browsers send
 * Sec-Fetch-Site), and always a JSON answer.
 */
final readonly class WidgetRequest
{
    public function __construct(private SchoolSettings $settings) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $request->headers->set('Accept', 'application/json');
        abort_unless($this->settings->get('asisten.widget_enabled') === true, 404);
        abort_if(in_array($request->headers->get('Sec-Fetch-Site'), ['cross-site', 'same-site'], true), 403);

        return $next($request);
    }
}
