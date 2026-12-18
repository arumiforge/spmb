<?php

declare(strict_types=1);

namespace App\Pdf;

/**
 * Page set-up shared by every engine. Margins in millimetres.
 */
final readonly class PdfOptions
{
    public function __construct(
        public PaperSize $paper = PaperSize::A4,
        public bool $landscape = false,
        public float $marginTop = 15.0,
        public float $marginRight = 15.0,
        public float $marginBottom = 15.0,
        public float $marginLeft = 15.0,
    ) {}

    /**
     * Page width and height in millimetres, after orientation.
     *
     * @return array{0: float, 1: float}
     */
    public function pageMillimetres(): array
    {
        [$width, $height] = $this->paper->millimetres();

        return $this->landscape ? [$height, $width] : [$width, $height];
    }

    /**
     * @return array{paper: string, landscape: bool, width: float, height: float, margins: array{0: float, 1: float, 2: float, 3: float}}
     */
    public function toArray(): array
    {
        [$width, $height] = $this->pageMillimetres();

        return [
            'paper' => $this->paper->value,
            'landscape' => $this->landscape,
            'width' => $width,
            'height' => $height,
            'margins' => [$this->marginTop, $this->marginRight, $this->marginBottom, $this->marginLeft],
        ];
    }
}
