<?php

declare(strict_types=1);

namespace Tests\Browser\Fixtures;

use App\Console\Commands\Testing\BrowserFixture;
use GdImage;
use Illuminate\Support\Facades\File;
use RuntimeException;

/**
 * TESTING ONLY: small upload files for the registration specs, drawn here (nothing real): a JPEG photo (300 × 400) and a
 * one-page PDF, written to storage/browser/files/. Returns their absolute paths and sizes. Central; no data.
 */
final class DaftarFiles implements BrowserFixture
{
    public function __invoke(array $data): array
    {
        $directory = storage_path('browser/files');
        File::ensureDirectoryExists($directory);

        $jpeg = $directory.'/pas-foto.jpg';
        $pdf = $directory.'/surat-keterangan.pdf';

        File::put($jpeg, $this->jpeg(300, 400));
        File::put($pdf, $this->pdf());

        return [
            'jpeg' => ['path' => $jpeg, 'name' => basename($jpeg), 'mimeType' => 'image/jpeg', 'bytes' => (int) filesize($jpeg)],
            'pdf' => ['path' => $pdf, 'name' => basename($pdf), 'mimeType' => 'application/pdf', 'bytes' => (int) filesize($pdf)],
        ];
    }

    private function jpeg(int $width, int $height): string
    {
        $image = imagecreatetruecolor($width, $height);

        if (! $image instanceof GdImage) {
            throw new RuntimeException('GD could not create an image.');
        }

        $background = imagecolorallocate($image, 210, 225, 240);
        $face = imagecolorallocate($image, 240, 200, 170);
        imagefilledrectangle($image, 0, 0, $width - 1, $height - 1, $background === false ? 0 : $background);
        imagefilledellipse($image, intdiv($width, 2), intdiv($height, 3), intdiv($width, 2), intdiv($height, 3), $face === false ? 0 : $face);

        ob_start();
        imagejpeg($image, null, 85);

        return (string) ob_get_clean();
    }

    /** A minimal valid one-page PDF. */
    private function pdf(): string
    {
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] >>',
        ];
        $body = "%PDF-1.4\n";
        $offsets = [];

        foreach ($objects as $index => $object) {
            $offsets[] = strlen($body);
            $body .= ($index + 1)." 0 obj\n{$object}\nendobj\n";
        }

        $xref = strlen($body);
        $body .= 'xref'."\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";

        foreach ($offsets as $offset) {
            $body .= sprintf("%010d 00000 n \n", $offset);
        }

        return $body.'trailer << /Size '.(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF\n";
    }
}
