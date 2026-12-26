<?php

declare(strict_types=1);

namespace App\Central\Ai;

/** One answer of an AI connection. */
final readonly class AiReply
{
    public function __construct(
        public string $text,
        public ?int $tokensIn = null,
        public ?int $tokensOut = null,
        public string $connection = '',
    ) {}
}
