<?php

declare(strict_types=1);

namespace App\Modules\Situs\Support\Seo;

use App\Http\Frontend\SchoolBranding;
use App\Platform\Settings\Contracts\SchoolSettings;
use GdImage;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * The share image of the current school (Open Graph, `situs.gambar-bagikan`; D-149, D-235): the uploaded
 * `school.branding.share_image` when there is one, else a 1200×630 PNG drawn with GD from the brand colour, the
 * square logo and the school name. A drawn image is kept on the school's own disk under a hash of its inputs, so it
 * is drawn once per change and never shared between schools. Built per call from the scoped settings (Octane).
 */
final readonly class ShareImage
{
    public const int WIDTH = 1200;

    public const int HEIGHT = 630;

    /** Folder of drawn images on the `school` disk. */
    public const string FOLDER = 'situs/gambar-bagikan';

    /** Raise when the drawing changes, so every school's cached image is drawn again. */
    private const int DESIGN = 1;

    private const string FONT = 'pdf/fonts/DejaVuSans-Bold.ttf';

    public function __construct(
        private ?string $uploaded,
        private string $color,
        private ?string $logo,
        private string $name,
    ) {}

    public static function current(): self
    {
        $settings = resolve(SchoolSettings::class);
        $branding = SchoolBranding::current();
        $uploaded = $settings->get('school.branding.share_image');
        $logo = $settings->get('school.branding.logo_square');
        $color = $branding->primaryColor();

        return new self(
            uploaded: is_string($uploaded) && trim($uploaded) !== '' ? trim($uploaded) : null,
            color: SchoolBranding::isColor($color) ? $color : SchoolBranding::DEFAULT_COLOR,
            logo: is_string($logo) && SchoolBranding::isBrandingPath(trim($logo)) ? trim($logo) : null,
            name: $branding->name(),
        );
    }

    /** The uploaded share image (`branding/<file>`, an http(s) URL or a root-relative path), or null. */
    public function uploaded(): ?string
    {
        return $this->uploaded;
    }

    /** Hash of everything the image is made of; also its ETag and the cache key. */
    public function hash(): string
    {
        return sha1(json_encode([self::DESIGN, $this->uploaded, $this->color, $this->logo, $this->name], JSON_THROW_ON_ERROR));
    }

    /** Short version for the image URL (`?v=…`), so a changed image is fetched again by link previews. */
    public function version(): string
    {
        return substr($this->hash(), 0, 12);
    }

    /** Path of the drawn image on the `school` disk. */
    public function path(): string
    {
        return self::FOLDER.'/'.$this->hash().'.png';
    }

    /**
     * The drawn PNG, from the school's disk or drawn now (older drawings are removed).
     */
    public function png(): string
    {
        $disk = $this->disk();
        $path = $this->path();

        if ($disk->exists($path)) {
            return (string) $disk->get($path);
        }

        $png = $this->draw();

        foreach ($disk->files(self::FOLDER) as $old) {
            $disk->delete($old);
        }

        $disk->put($path, $png);

        return $png;
    }

    /** Draws the image: brand colour, soft circles, the logo on a white disc and the school name. */
    public function draw(): string
    {
        $image = imagecreatetruecolor(self::WIDTH, self::HEIGHT);
        [$red, $green, $blue] = $this->rgb($this->color);
        imagefill($image, 0, 0, $this->allocate($image, $red, $green, $blue));

        // Soft circles in the corners keep a plain colour from looking empty.
        $soft = $this->allocate($image, 255, 255, 255, 112);
        imagefilledellipse($image, self::WIDTH - 60, 40, 520, 520, $soft);
        imagefilledellipse($image, 140, self::HEIGHT + 40, 360, 360, $soft);

        $font = resource_path(self::FONT);
        $hasFont = is_file($font);
        $logo = $this->logoImage();
        $textX = 90;

        if ($logo instanceof GdImage) {
            $size = 300;
            $centerX = $hasFont ? 90 + intdiv($size, 2) : intdiv(self::WIDTH, 2);
            $centerY = intdiv(self::HEIGHT, 2);
            imagefilledellipse($image, $centerX, $centerY, $size, $size, $this->allocate($image, 255, 255, 255));
            $this->place($image, $logo, $centerX, $centerY, 200);
            $textX = 90 + $size + 60;
        }

        if ($hasFont) {
            $light = (0.2126 * $red + 0.7152 * $green + 0.0722 * $blue) / 255 > 0.6;
            $ink = $light ? $this->allocate($image, 17, 24, 39) : $this->allocate($image, 255, 255, 255);
            $this->writeName($image, $font, $ink, $textX, self::WIDTH - 80 - $textX);
        }

        ob_start();
        imagepng($image, null, 6);

        return (string) ob_get_clean();
    }

    private function disk(): Filesystem
    {
        return Storage::disk('school');
    }

    /** The square logo from the school's disk, or null (missing file, not a picture, or an outside URL). */
    private function logoImage(): ?GdImage
    {
        if ($this->logo === null || ! $this->disk()->exists($this->logo)) {
            return null;
        }

        $bytes = $this->disk()->get($this->logo);
        $logo = is_string($bytes) && $bytes !== '' ? @imagecreatefromstring($bytes) : false;

        return $logo instanceof GdImage ? $logo : null;
    }

    /** Copies `$logo` into a `$box`×`$box` square centred on (`$x`, `$y`), keeping its proportions. */
    private function place(GdImage $image, GdImage $logo, int $x, int $y, int $box): void
    {
        $width = imagesx($logo);
        $height = imagesy($logo);
        $scale = min($box / max(1, $width), $box / max(1, $height));
        $targetWidth = max(1, (int) round($width * $scale));
        $targetHeight = max(1, (int) round($height * $scale));

        imagecopyresampled(
            $image, $logo,
            $x - intdiv($targetWidth, 2), $y - intdiv($targetHeight, 2), 0, 0,
            $targetWidth, $targetHeight, $width, $height,
        );
    }

    /** The school name in up to three lines, as large as fits, centred vertically. */
    private function writeName(GdImage $image, string $font, int $ink, int $x, int $maxWidth): void
    {
        $size = 64;
        $lines = $this->wrap($this->name, $font, $size, $maxWidth);

        foreach ([56, 48, 40, 34, 28] as $smaller) {
            if (count($lines) <= 3) {
                break;
            }

            $size = $smaller;
            $lines = $this->wrap($this->name, $font, $size, $maxWidth);
        }

        $lines = array_slice($lines, 0, 3);
        $lineHeight = (int) round($size * 1.35);
        $y = intdiv(self::HEIGHT - $lineHeight * count($lines), 2) + $size;

        foreach ($lines as $line) {
            imagettftext($image, $size, 0, $x, $y, $ink, $font, $line);
            $y += $lineHeight;
        }
    }

    /**
     * @return list<string>
     */
    private function wrap(string $text, string $font, int $size, int $maxWidth): array
    {
        $lines = [];
        $line = '';

        foreach (preg_split('/\s+/u', trim($text)) ?: [] as $word) {
            $candidate = $line === '' ? $word : $line.' '.$word;

            if ($line !== '' && $this->width($candidate, $font, $size) > $maxWidth) {
                $lines[] = $line;
                $line = $word;
            } else {
                $line = $candidate;
            }
        }

        if ($line !== '') {
            $lines[] = $line;
        }

        return $lines;
    }

    private function width(string $text, string $font, int $size): int
    {
        $box = imagettfbbox($size, 0, $font, $text);

        if ($box === false || ! is_int($box[0] ?? null) || ! is_int($box[2] ?? null)) {
            return 0;
        }

        return abs($box[2] - $box[0]);
    }

    /**
     * @return array{int<0, 255>, int<0, 255>, int<0, 255>}
     */
    private function rgb(string $color): array
    {
        $hex = ltrim($color, '#');

        if (strlen($hex) === 3) {
            $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        }

        return [$this->channel(substr($hex, 0, 2)), $this->channel(substr($hex, 2, 2)), $this->channel(substr($hex, 4, 2))];
    }

    /**
     * One colour channel from two hex digits; anything that is not hex reads as 0.
     *
     * @return int<0, 255>
     */
    private function channel(string $hex): int
    {
        return ctype_xdigit($hex) ? max(0, min(255, intval($hex, 16))) : 0;
    }

    /**
     * @param  int<0, 255>  $red
     * @param  int<0, 255>  $green
     * @param  int<0, 255>  $blue
     * @param  int<0, 127>  $alpha
     */
    private function allocate(GdImage $image, int $red, int $green, int $blue, int $alpha = 0): int
    {
        $color = imagecolorallocatealpha($image, $red, $green, $blue, $alpha);

        if ($color === false) {
            throw new RuntimeException('The share image could not allocate a colour.');
        }

        return $color;
    }
}
