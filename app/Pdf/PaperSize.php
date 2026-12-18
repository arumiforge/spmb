<?php

declare(strict_types=1);

namespace App\Pdf;

/**
 * Paper sizes the templates may ask for (D-170: A4, and F4 where a document asks).
 */
enum PaperSize: string
{
    case A4 = 'A4';
    case F4 = 'F4';

    /**
     * Portrait width and height in millimetres.
     *
     * @return array{0: float, 1: float}
     */
    public function millimetres(): array
    {
        return match ($this) {
            self::A4 => [210.0, 297.0],
            self::F4 => [215.0, 330.0],
        };
    }
}
