<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Submit;

use RuntimeException;

/**
 * Submit did not create a registration; nothing was written and no number was used. `errors` is keyed like the
 * page's fields: `answers.<step>.<field>` for an answer, `form` for the general message (first incomplete step,
 * registration closed, number sequence full), `consent` for an unticked statement and `turnstile` for the robot check.
 */
final class SubmitRefused extends RuntimeException
{
    public const string FORM = 'form';

    public const string CONSENT = 'consent';

    public const string TURNSTILE = 'turnstile';

    /**
     * @param  array<string, list<string>>  $errors
     */
    public function __construct(string $message, public readonly array $errors)
    {
        parent::__construct($message);
    }

    /**
     * One message under one key (also the general message).
     */
    public static function with(string $key, string $message): self
    {
        return new self($message, [$key => [$message]]);
    }
}
