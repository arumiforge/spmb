<?php

declare(strict_types=1);

namespace App\Pdf\Exceptions;

use App\Pdf\Engine;
use RuntimeException;
use Throwable;

/**
 * An engine could not produce the document. The message is technical (logs, Platform Admin); staff see a plain
 * Indonesian message from the caller.
 */
final class PdfEngineFailed extends RuntimeException
{
    public function __construct(public readonly ?Engine $engine, string $message, ?Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
    }

    public static function because(Engine $engine, string $reason, ?Throwable $previous = null): self
    {
        return new self($engine, sprintf('PDF engine %s failed: %s', $engine->value, $reason), $previous);
    }
}
