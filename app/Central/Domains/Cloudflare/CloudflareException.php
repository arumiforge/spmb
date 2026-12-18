<?php

declare(strict_types=1);

namespace App\Central\Domains\Cloudflare;

use RuntimeException;

/**
 * A Cloudflare call failed. The message is plain text for the Platform Admin screen (technical terms allowed) and
 * never holds the API token.
 */
final class CloudflareException extends RuntimeException {}
