<?php

declare(strict_types=1);

namespace App\Modules\Berkas\Uploads;

use RuntimeException;

/**
 * An upload the service will not keep (D-244). The message is friendly Indonesian (or the applicant's language) and
 * safe to show as is; `reason` is a stable code for callers and tests.
 */
final class UploadRefused extends RuntimeException
{
    public const string NOT_ACCEPTED = 'not_accepted';

    public const string FAILED = 'failed';

    public const string TYPE = 'type';

    public const string TOO_BIG = 'too_big';

    public const string IMAGE_TOO_BIG = 'image_too_big';

    public const string UNREADABLE = 'unreadable';

    public const string STORAGE_FULL = 'storage_full';

    public const string MISSING = 'missing';

    public function __construct(public readonly string $reason, string $message)
    {
        parent::__construct($message);
    }

    /**
     * @param  array<string, string|int>  $replace
     */
    public static function because(string $reason, string $key, array $replace = []): self
    {
        $line = __('Berkas.refused.'.$key, $replace);

        return new self($reason, is_string($line) ? $line : 'Berkas.refused.'.$key);
    }
}
