<?php

declare(strict_types=1);

namespace Tests\Browser\Fixtures;

use App\Console\Commands\Testing\BrowserFixture;
use App\Modules\Kartu\Models\CardToken;
use App\Modules\Pendaftaran\Models\Registration;

/**
 * TESTING ONLY: the token behind the card's QR code (`/kartu/<token>`) of a registration of the school (`--school`),
 * found by its number (data `number`). `token` is null while no card has been issued (the first download issues
 * one). Only for the check page spec; the token is never shown or logged by the app itself.
 */
final class CekStatusCard implements BrowserFixture
{
    public function __invoke(array $data): array
    {
        $number = is_string($data['number'] ?? null) ? trim($data['number']) : '';
        $registration = Registration::query()->where('registration_number', $number)->first();

        if (! $registration instanceof Registration) {
            return ['found' => false, 'token' => null];
        }

        $card = CardToken::query()->active()->where('registration_id', $registration->id)->latest('id')->first();

        return ['found' => true, 'token' => $card instanceof CardToken ? $card->token : null];
    }
}
