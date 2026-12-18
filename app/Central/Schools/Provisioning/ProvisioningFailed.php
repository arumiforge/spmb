<?php

declare(strict_types=1);

namespace App\Central\Schools\Provisioning;

use RuntimeException;

/**
 * A provisioning step stopped for a reason the Platform Admin can act on. The message is stored as the step's
 * error and shown as is: keep it short and never put a password or other secret in it.
 */
final class ProvisioningFailed extends RuntimeException {}
