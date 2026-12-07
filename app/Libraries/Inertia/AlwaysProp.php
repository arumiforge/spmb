<?php

declare(strict_types=1);

namespace App\Libraries\Inertia;

use Closure;

/**
 * A prop sent on every response, also when a partial reload asks only for other props
 * (`Inertia::always()`). Used for `errors`.
 */
final readonly class AlwaysProp
{
    public function __construct(public mixed $value)
    {
    }

    public function resolve(): mixed
    {
        return $this->value instanceof Closure ? ($this->value)() : $this->value;
    }
}
