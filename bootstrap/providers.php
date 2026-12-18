<?php

declare(strict_types=1);

use App\Pdf\PdfServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\TenancyServiceProvider;

return [
    AppServiceProvider::class,
    TenancyServiceProvider::class,
    PdfServiceProvider::class,
];
