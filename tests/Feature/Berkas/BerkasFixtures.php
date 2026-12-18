<?php

declare(strict_types=1);

namespace Tests\Feature\Berkas;

use App\Central\Models\School;
use App\Modules\Pendaftaran\Drafts\DraftSession;
use App\Modules\Pendaftaran\Models\RegistrationDraft;
use App\Modules\Pengaturan\Models\AcademicYear;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Pest\Support\HigherOrderTapProxy;
use RuntimeException;
use Spatie\Multitenancy\Events\MadeTenantCurrentEvent;
use Tests\TestCase;

/**
 * Drafts, sessions and files for the Berkas tests (current school). All images are drawn here; nothing is real.
 */
final class BerkasFixtures
{
    /** @var array<string, string> */
    private static array $session = [];

    /**
     * Send the next requests with these session values. `withSession()` does not reach a school host: the session
     * store is rebuilt once the host's school is current (PrefixCacheTask), so the values are put into the new store
     * right after that, before the session starts.
     *
     * @param  array<string, string>  $session
     */
    public static function session(array $session): TestCase
    {
        self::$session = $session;
        $app = app();

        if (! $app->bound(self::class.'.listening')) {
            $app->instance(self::class.'.listening', true);
            Event::listen(MadeTenantCurrentEvent::class, static function (): void {
                foreach (self::$session as $key => $value) {
                    resolve('session.store')->put($key, $value);
                }
            });
        }

        School::forgetCurrent();
        $test = test();
        $test = $test instanceof HigherOrderTapProxy ? $test->target : $test;
        assert($test instanceof TestCase);

        return $test;
    }

    /**
     * A live draft of the current school and the session values that make it the applicant's own.
     *
     * @return array{RegistrationDraft, array<string, string>}
     */
    public static function draft(?AcademicYear $year = null): array
    {
        $year ??= AcademicYear::query()->first() ?? AcademicYear::factory()->current()->create();
        $token = Str::random(DraftSession::TOKEN_BYTES * 2);

        $draft = RegistrationDraft::query()->create([
            'academic_year_id' => $year->id,
            'token_hash' => RegistrationDraft::hashToken($token),
            'expires_at' => now()->addMinutes(30),
        ]);

        return [$draft, [DraftSession::SESSION_KEY => $token]];
    }

    /**
     * A noisy JPEG (so it compresses badly) of `$width` × `$height`, optionally with an EXIF block that names a camera
     * and an orientation.
     */
    public static function jpeg(int $width, int $height, int $quality = 100, ?int $orientation = null, string $camera = 'KameraRahasia'): string
    {
        $bytes = self::encode(self::noise($width, $height), static fn (GdImage $image): bool => imagejpeg($image, null, $quality));

        return $orientation === null ? $bytes : substr($bytes, 0, 2).self::exifSegment($orientation, $camera).substr($bytes, 2);
    }

    public static function png(int $width, int $height): string
    {
        return self::encode(self::noise($width, $height), static fn (GdImage $image): bool => imagepng($image, null, 0));
    }

    public static function file(string $name, string $contents): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, $contents);
    }

    /** A minimal PDF (enough for fileinfo), padded to about `$kilobytes`. */
    public static function pdf(int $kilobytes = 1): string
    {
        $head = "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\n";
        $tail = "trailer << /Root 1 0 R >>\n%%EOF\n";

        return $head.'%'.str_repeat('x', max(0, $kilobytes * 1024 - strlen($head) - strlen($tail) - 2))."\n".$tail;
    }

    private static function noise(int $width, int $height): GdImage
    {
        $image = imagecreatetruecolor($width, $height);

        if (! $image instanceof GdImage) {
            throw new RuntimeException('GD could not create an image.');
        }

        mt_srand($width * 7919 + $height);

        for ($x = 0; $x < $width; $x += 4) {
            for ($y = 0; $y < $height; $y += 4) {
                $colour = imagecolorallocate($image, mt_rand(0, 255), mt_rand(0, 255), mt_rand(0, 255));
                imagefilledrectangle($image, $x, $y, $x + 3, $y + 3, $colour === false ? 0 : $colour);
            }
        }

        return $image;
    }

    /**
     * @param  callable(GdImage): bool  $write
     */
    private static function encode(GdImage $image, callable $write): string
    {
        ob_start();
        $write($image);

        return (string) ob_get_clean();
    }

    /** An APP1 EXIF segment (big endian) with Make and Orientation. */
    private static function exifSegment(int $orientation, string $camera): string
    {
        $make = $camera."\0";
        $dataOffset = 8 + 2 + 2 * 12 + 4;
        $tiff = "MM\x00\x2A".pack('N', 8)
            .pack('n', 2)
            .pack('nnNN', 0x010F, 2, strlen($make), $dataOffset)
            .pack('nnNnn', 0x0112, 3, 1, $orientation, 0)
            .pack('N', 0)
            .$make;
        $payload = "Exif\x00\x00".$tiff;

        return "\xFF\xE1".pack('n', strlen($payload) + 2).$payload;
    }
}
