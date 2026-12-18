<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Submit;

use Illuminate\Http\Request;

/**
 * What the form page sends with "Kirim" (`POST daftar/kirim`), besides the draft found through the session: the robot
 * check token, the ticked statements (optional: the answers of the statements step are used when absent), the
 * built-in "data benar" tick (asked only when the class has no active statement) and where the request came from.
 */
final readonly class SubmitInput
{
    /**
     * @param  list<string>|null  $statements  ticked statement codes; null keeps the draft's saved answer
     */
    public function __construct(
        public ?string $turnstile = null,
        public ?array $statements = null,
        public bool $confirmed = false,
        public ?string $ip = null,
        public ?string $userAgent = null,
    ) {}

    public static function fromRequest(Request $request): self
    {
        $token = $request->input('turnstile', $request->input('cf-turnstile-response'));
        $statements = $request->input('statements');
        $userAgent = $request->userAgent();

        return new self(
            turnstile: is_string($token) ? trim($token) : null,
            statements: is_array($statements) ? array_values(array_filter($statements, is_string(...))) : null,
            confirmed: $request->boolean('confirm'),
            ip: $request->ip(),
            userAgent: $userAgent === null ? null : mb_substr($userAgent, 0, 500),
        );
    }
}
