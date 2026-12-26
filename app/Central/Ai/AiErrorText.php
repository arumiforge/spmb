<?php

declare(strict_types=1);

namespace App\Central\Ai;

use App\Central\Ai\Models\AiConnection;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Str;
use Throwable;

/**
 * The error of an AI service as it may be stored and shown: one short line without the connection's key. Services
 * sometimes repeat the key, whole or half hidden ("sk-ab****wxyz"), so any word that holds the start or the end of
 * the key is masked too.
 */
final class AiErrorText
{
    private const string MASK = '***';

    public static function of(Throwable $exception, AiConnection $connection): string
    {
        $text = trim((string) preg_replace('/\s+/u', ' ', mb_scrub($exception->getMessage())));

        return Str::limit(self::withoutKey($text, self::key($connection)), 290);
    }

    private static function withoutKey(string $text, string $key): string
    {
        if ($key === '') {
            return $text;
        }

        $text = str_replace([$key, rawurlencode($key), trim((string) json_encode($key), '"')], self::MASK, $text);

        if (strlen($key) < 8) {
            return $text;
        }

        $ends = preg_quote(substr($key, 0, 4), '/').'|'.preg_quote(substr($key, -4), '/');

        return (string) preg_replace('/[^\s"\'()<>,;]*(?:'.$ends.')[^\s"\'()<>,;]*/', self::MASK, $text);
    }

    private static function key(AiConnection $connection): string
    {
        try {
            $key = $connection->getAttribute('api_key');

            return is_string($key) ? $key : '';
        } catch (DecryptException) {
            // Not readable any more (the application key changed): nothing was sent, so nothing can be repeated.
            return '';
        }
    }
}
