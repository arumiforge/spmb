<?php

declare(strict_types=1);

namespace App\Modules\Kartu\Cards;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

/**
 * Draws the card's QR code as inline vector SVG (D-247). The code carries only the absolute URL of the check page
 * (`/kartu/<token>`): no number, name or identity number, so a photo of the card reveals nothing on its own.
 */
final readonly class CardQr
{
    public const int SIZE = 160;

    /** The SVG markup for `$url`, without the XML header so it can sit inside HTML. */
    public function svg(string $url): string
    {
        $writer = new Writer(new ImageRenderer(new RendererStyle(self::SIZE, 1), new SvgImageBackEnd));
        $svg = $writer->writeString($url);

        return trim((string) preg_replace('/^<\?xml[^>]*\?>\s*/', '', $svg));
    }
}
