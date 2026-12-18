<?php

declare(strict_types=1);

namespace App\Platform\Modules\Contracts;

/**
 * A menu entry a module contributes (data only; R3 renders it). `route` is a route name; `permission` hides the
 * entry from users without it. Hidden when the module is off for the school (D-147).
 */
final readonly class MenuItem
{
    /**
     * @param  list<MenuItem>  $children
     */
    public function __construct(
        public string $key,
        public string $label,
        public ?string $route = null,
        public ?string $permission = null,
        public ?string $icon = null,
        public string $group = 'utama',
        public int $order = 100,
        public array $children = [],
    ) {}
}
