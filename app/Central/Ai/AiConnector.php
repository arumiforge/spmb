<?php

declare(strict_types=1);

namespace App\Central\Ai;

use App\Central\Ai\Models\AiConnection;
use Throwable;

/** Sends one conversation through one connection. Bound to PrismConnector; tests bind a fake (no real AI service). */
interface AiConnector
{
    /**
     * @param  list<array{role: 'user'|'assistant', content: string}>  $messages
     *
     * @throws Throwable when the service refuses, fails, times out or answers nothing
     */
    public function send(AiConnection $connection, string $system, array $messages, ?int $timeout = null): AiReply;
}
