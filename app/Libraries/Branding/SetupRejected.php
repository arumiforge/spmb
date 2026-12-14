<?php

declare(strict_types=1);

namespace App\Libraries\Branding;

use RuntimeException;

/**
 * A school setup file (setup.json) that cannot be loaded; nothing was written.
 */
final class SetupRejected extends RuntimeException
{
}
