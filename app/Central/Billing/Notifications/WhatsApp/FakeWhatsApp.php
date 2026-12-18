<?php

declare(strict_types=1);

namespace App\Central\Billing\Notifications\WhatsApp;

use Illuminate\Support\Facades\Log;

/**
 * Driver `fake` (D-234): keeps the messages of the current request or job in memory (a scoped binding, so nothing
 * survives into the next request on Octane or the next job on a worker) and writes each one to the log, for tests
 * and demo servers. Never calls an outside service.
 */
final class FakeWhatsApp implements WhatsAppSender
{
    /** @var list<array{to: string, text: string}> */
    private array $messages = [];

    public function send(string $to, string $text): string
    {
        $this->messages[] = ['to' => $to, 'text' => $text];
        Log::info('WhatsApp (fake) to '.$to.': '.$text);

        return 'sent';
    }

    /**
     * @return list<array{to: string, text: string}>
     */
    public function messages(): array
    {
        return $this->messages;
    }
}
