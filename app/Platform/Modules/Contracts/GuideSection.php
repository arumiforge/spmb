<?php

declare(strict_types=1);

namespace App\Platform\Modules\Contracts;

/**
 * A section of the in-app guide (/panduan) a module contributes; hidden when the module is off (D-147).
 * `page` names the guide page: the Markdown file `app/Modules/Panduan/Guide/<page>.md` (D-263). `roles` the roles it is
 * written for (empty: every role); `permission`, when given, hides the section on the guide of a role without it
 * (D-163).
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
        public ?string $permission = null,
    ) {}
}
