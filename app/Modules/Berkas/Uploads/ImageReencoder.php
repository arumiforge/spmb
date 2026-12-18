<?php

declare(strict_types=1);

namespace App\Modules\Berkas\Uploads;

use GdImage;

/**
 * Re-encodes an uploaded photo with GD (D-036, D-043, D-244): the EXIF orientation is applied (when the exif
 * extension is there), the longest edge is scaled down to `$maxEdge`, and the image is written again in its own
 * format, which drops EXIF and every other kind of metadata (location, camera). JPEG and WebP use `$quality`; PNG is
 * lossless (highest compression). Returns null when GD cannot read the file or it has too many pixels.
 */
final class ImageReencoder
{
    /** Images above this many pixels are refused before decoding (about 40 megapixels; GD needs ~5 bytes each). */
    public const int MAX_PIXELS = 40_000_000;

    public function reencode(string $path, string $extension, int $maxEdge, int $quality): ?string
    {
        $size = @getimagesize($path);

        if ($size === false || $size[0] < 1 || $size[1] < 1 || $size[0] * $size[1] > self::MAX_PIXELS) {
            return null;
        }

        $contents = @file_get_contents($path);
        $image = is_string($contents) && $contents !== '' ? @imagecreatefromstring($contents) : false;
        unset($contents);

        if (! $image instanceof GdImage) {
            return null;
        }

        if ($extension === 'jpg') {
            $image = $this->orient($image, $path);
        }

        $image = $this->scale($image, max(1, $maxEdge));

        return $this->encode($image, $extension, max(1, min(100, $quality)));
    }

    private function orient(GdImage $image, string $path): GdImage
    {
        if (! function_exists('exif_read_data')) {
            return $image;
        }

        $exif = @exif_read_data($path);
        $orientation = is_array($exif) && is_int($exif['Orientation'] ?? null) ? $exif['Orientation'] : 1;

        // Orientation 2–8: mirror first where needed, then turn (imagerotate turns counter-clockwise).
        if (in_array($orientation, [2, 5, 7], true)) {
            imageflip($image, IMG_FLIP_HORIZONTAL);
        }

        if ($orientation === 4) {
            imageflip($image, IMG_FLIP_VERTICAL);
        }

        $angle = match ($orientation) {
            3 => 180,
            5, 8 => 90,
            6, 7 => 270,
            default => 0,
        };

        if ($angle === 0) {
            return $image;
        }

        $rotated = imagerotate($image, $angle, 0);

        return $rotated instanceof GdImage ? $rotated : $image;
    }

    private function scale(GdImage $image, int $maxEdge): GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $longest = max($width, $height);

        if ($longest <= $maxEdge) {
            return $image;
        }

        $ratio = $maxEdge / $longest;
        $scaled = imagescale($image, max(1, (int) round($width * $ratio)), max(1, (int) round($height * $ratio)), IMG_BICUBIC);

        return $scaled instanceof GdImage ? $scaled : $image;
    }

    private function encode(GdImage $image, string $extension, int $quality): ?string
    {
        if ($extension !== 'jpg') {
            imagealphablending($image, false);
            imagesavealpha($image, true);
        }

        ob_start();

        $written = match ($extension) {
            'jpg' => imagejpeg($image, null, $quality),
            'png' => imagepng($image, null, 9),
            'webp' => imagewebp($image, null, $quality),
            default => false,
        };

        $bytes = ob_get_clean();

        return $written && is_string($bytes) && $bytes !== '' ? $bytes : null;
    }
}
