<?php

declare(strict_types=1);

namespace App\Platform\Modules\Contracts;

/**
 * A section of the in-app guide (/panduan) a module contributes; hidden when the module is off (D-147).
 * `page` names the guide page (R3/R7 decide the format), `roles` the roles it is written for.
 */
final readonly class GuideSection
{
    /**
     * @param  list<string>  $roles
     */
    public function __construct(
        public string $key,
        public string $title,
        public string $page,
        public array $roles = [],
        public int $order = 100,
    ) {}
}
