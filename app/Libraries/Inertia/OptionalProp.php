<?php

declare(strict_types=1);

namespace App\Libraries\Inertia;

use Closure;

/**
 * A prop sent only when a partial reload asks for it by name (`Inertia::optional()`), never on a
 * full visit, so expensive data can wait until the page requests it.
 */
final readonly class OptionalProp
{
    public function __construct(public Closure $callback)
    {
    }

    public function resolve(): mixed
    {
        return ($this->callback)();
    }
}
