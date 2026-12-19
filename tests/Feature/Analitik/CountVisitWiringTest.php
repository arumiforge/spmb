<?php

declare(strict_types=1);

use App\Central\Billing\Access\SubscriptionGate;
use App\Central\Support\Http\EnsureSupportSession;
use App\Modules\Analitik\Http\Middleware\CountVisit;
use Illuminate\Contracts\Http\Kernel as HttpKernelContract;
use Illuminate\Foundation\Http\Kernel as HttpKernel;
use Illuminate\Routing\Router;

it('keeps every web middleware a provider adds when the HTTP kernel syncs its groups to the router again', function (): void {
    $kernel = resolve(HttpKernelContract::class);
    assert($kernel instanceof HttpKernel);

    // Any later change through the kernel copies the kernel's groups over the router's.
    $kernel->appendMiddlewareToGroup('web', SubscriptionGate::class);

    expect(resolve(Router::class)->getMiddlewareGroups()['web'])
        ->toContain(CountVisit::class, SubscriptionGate::class, EnsureSupportSession::class);
});
