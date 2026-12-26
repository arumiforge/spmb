<?php

declare(strict_types=1);

use App\Http\Frontend\Locales;
use App\Http\Frontend\PublicRoute;
use App\Modules\Asisten\Http\Controllers\AskController;
use App\Modules\Asisten\Http\WidgetRequest;
use Illuminate\Support\Facades\Route;

/*
 * The widget's endpoints in every language, outside the `web` group (D-281): no session, no cookie and so no CSRF
 * token; WidgetRequest refuses calls from other websites. Loaded by AsistenServiceProvider with `school` and
 * `module:asisten`.
 */
foreach (Locales::ALL as $locale) {
    Route::middleware(['locale:'.$locale, WidgetRequest::class])->group(static function () use ($locale): void {
        Route::post(PublicRoute::uri('asisten/tanya', $locale), [AskController::class, 'ask'])
            ->middleware('throttle:asisten-tanya')->name(PublicRoute::name('asisten.tanya', $locale));
        Route::post(PublicRoute::uri('asisten/pilihan', $locale), [AskController::class, 'choose'])
            ->middleware('throttle:asisten-pilihan')->name(PublicRoute::name('asisten.pilihan', $locale));
    });
}
