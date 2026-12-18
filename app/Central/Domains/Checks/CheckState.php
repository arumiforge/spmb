<?php

declare(strict_types=1);

namespace App\Central\Domains\Checks;

/**
 * State of one checklist item (D-220): `skipped` when an earlier item makes it meaningless or Cloudflare is not
 * set up for the platform.
 */
enum CheckState: string
{
    case Ok = 'ok';
    case Failed = 'failed';
    case Skipped = 'skipped';
}
