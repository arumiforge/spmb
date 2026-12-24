<?php

declare(strict_types=1);

namespace App\Modules\Tes\Http\Controllers\Jadwal;

use App\Modules\Pengaturan\Http\Support\Copy;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/**
 * Shared steps of the scheduling pages (`tes.atur`, R14): rooms, the test calendar and sessions. A refusal about the
 * whole row (`row`: still in use) becomes an error toast; other validation errors go back to the form fields.
 */
abstract class JadwalController
{
    /**
     * Runs one write and returns to `$to` with the success text the write returns. A `row` error returns to `$to`
     * with an error toast; other errors go back to the form.
     *
     * @param  Closure(): string  $write  returns the success text
     *
     * @throws ValidationException
     */
    protected static function attempt(Closure $write, string $to): RedirectResponse
    {
        try {
            $success = $write();
        } catch (ValidationException $exception) {
            $rows = $exception->errors()['row'] ?? null;
            $row = is_array($rows) ? Arr::first($rows) : null;

            if (is_string($row)) {
                Inertia::flash('error', $row);

                return redirect($to);
            }

            throw $exception;
        }

        Inertia::flash('success', $success);

        return redirect($to);
    }

    /**
     * @param  array<string, string|int>  $replace
     */
    protected static function line(string $key, array $replace = []): string
    {
        return Copy::get('TesJadwal.'.$key, $replace);
    }

    /**
     * Breadcrumbs: "Tes Penempatan", then the page.
     *
     * @return list<array{label: string}>
     */
    protected static function crumbs(string $title): array
    {
        return [['label' => self::line('crumb')], ['label' => $title]];
    }
}
