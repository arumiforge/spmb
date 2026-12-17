<?php

declare(strict_types=1);

use CodeIgniter\HTTP\CURLRequest;
use CodeIgniter\HTTP\Exceptions\HTTPException;
use CodeIgniter\HTTP\Response;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\HTTP\URI;
use CodeIgniter\Test\CIUnitTestCase;
use Config\App;
use Modules\Pesan\Libraries\Drivers\FonnteDriver;
use Modules\Pesan\Libraries\SecretBox;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Database\FastDatabase;

/**
 * The Fonnte driver (D-157) against a mocked HTTP client only: the request it builds, success, every refusal
 * kind (final or retryable) and that no error text holds the token. No test calls the real API.
 *
 * @internal
 */
final class FonnteDriverTest extends CIUnitTestCase
{
    use FastDatabase;

    private const TOKEN = 'TokenRahasia-Fonnte-9xQz';

    protected $namespace;
    protected $refresh = true;

    protected function tearDown(): void
    {
        setting()->forget('Pesan.fonnteToken');
        parent::tearDown();
    }

    /**
     * A CURLRequest that never touches the network: replies are queued, requests recorded.
     *
     * @param list<array{0: int, 1: string}|Throwable> $replies
     */
    private static function client(array $replies): CURLRequest
    {
        $config = config(App::class);

        return new class ($config, $replies) extends CURLRequest {
            /**
             * @var list<array{method: string, url: string, options: array<string, mixed>}>
             */
            public array $requests = [];

            /**
             * @param list<array{0: int, 1: string}|Throwable> $replies
             */
            public function __construct(App $config, private array $replies)
            {
                parent::__construct($config, new URI(), new Response($config), []);
            }

            public function request($method, string $url, array $options = []): ResponseInterface
            {
                $this->requests[] = ['method' => (string) $method, 'url' => $url, 'options' => $options];
                $next             = array_shift($this->replies) ?? throw new RuntimeException('No reply queued.');

                if ($next instanceof Throwable) {
                    throw $next;
                }

                $response = new Response(config(App::class));

                return $response->setStatusCode($next[0])->setBody($next[1]);
            }
        };
    }

    public function testSuccessSendsTheDocumentedRequest(): void
    {
        $client = self::client([[200, (string) json_encode(['status' => true, 'detail' => 'success! message in queue', 'id' => ['80367170'], 'process' => 'pending', 'requestid' => 2_937_124, 'target' => ['6281234567890']])]]);
        $result = (new FonnteDriver(self::TOKEN, $client))->send('6281234567890', 'Halo Bapak/Ibu');

        $this->assertTrue($result->ok);
        $this->assertSame('80367170', $result->messageId);
        $this->assertCount(1, $client->requests);

        $request = $client->requests[0];
        $this->assertSame('POST', $request['method']);
        $this->assertSame('https://api.fonnte.com/send', $request['url']);
        $this->assertSame(self::TOKEN, $request['options']['headers']['Authorization']);
        $this->assertStringNotContainsString('Bearer', $request['options']['headers']['Authorization']);
        $this->assertSame(['target' => '6281234567890', 'message' => 'Halo Bapak/Ibu', 'countryCode' => '62'], $request['options']['form_params']);
        $this->assertIsString($request['options']['form_params']['countryCode']);
        $this->assertFalse($request['options']['http_errors']);
        $this->assertSame(15, $request['options']['timeout']);
    }

    public function testCapitalisedStatusAndScalarIdAreAccepted(): void
    {
        $client = self::client([[200, '{"Status": true, "id": 123}']]);
        $result = (new FonnteDriver(self::TOKEN, $client))->send('6281234567890', 'Halo');

        $this->assertTrue($result->ok);
        $this->assertSame('123', $result->messageId);
    }

    #[DataProvider('provideRefusalsAreFinal')]
    public function testRefusalsAreFinal(string $reason, string $expected): void
    {
        foreach (['status', 'Status'] as $key) {
            $client = self::client([[200, (string) json_encode([$key => false, 'reason' => $reason, 'requestid' => 1])]]);
            $result = (new FonnteDriver(self::TOKEN, $client))->send('6281234567890', 'Halo');

            $this->assertFalse($result->ok);
            $this->assertFalse($result->retryable, $reason);
            $this->assertStringContainsString($expected, (string) $result->error);
            $this->assertStringNotContainsString(self::TOKEN, (string) $result->error);
        }
    }

    /**
     * @return iterable<string, array{0: string, 1: string}>
     */
    public static function provideRefusalsAreFinal(): iterable
    {
        yield 'token' => ['token invalid', 'Token layanan WhatsApp tidak berlaku'];

        yield 'device' => ['devices must belong to an account', 'Nomor pengirim belum terhubung'];

        yield 'input' => ['input invalid', 'Isi pesan ditolak'];

        yield 'target' => ['target invalid', 'Nomor WhatsApp tujuan tidak dikenali'];

        yield 'quota' => ['insufficient quota', 'Kuota layanan WhatsApp habis'];

        yield 'other' => ['something new', 'Pesan ditolak oleh layanan WhatsApp (something new)'];
    }

    public function testBusyServerNetworkAndUnreadableAnswersAreRetryable(): void
    {
        $client = self::client([
            [429, '{"status": false, "reason": "rate limit"}'],
            [500, 'Internal Server Error'],
            [503, ''],
            [200, '<html>oops</html>'],
            HTTPException::forCurlError('28', 'Operation timed out after 15000 milliseconds with token ' . self::TOKEN),
            HTTPException::forCurlError('7', 'Failed to connect to api.fonnte.com'),
            [200, '{"status": false, "reason": "disconnected device"}'],
        ]);
        $driver = new FonnteDriver(self::TOKEN, $client);

        for ($i = 0; $i < 7; $i++) {
            $result = $driver->send('6281234567890', 'Halo');
            $this->assertFalse($result->ok, "reply {$i}");
            $this->assertTrue($result->retryable, "reply {$i}");
            $this->assertNotSame('', (string) $result->error);
            $this->assertStringNotContainsString(self::TOKEN, (string) $result->error);
        }
    }

    public function testRefusedHttpWithoutReasonIsFinal(): void
    {
        $result = (new FonnteDriver(self::TOKEN, self::client([[401, '{"status": false}']])))->send('6281234567890', 'Halo');

        $this->assertFalse($result->ok);
        $this->assertFalse($result->retryable);
        $this->assertStringContainsString('401', (string) $result->error);
    }

    public function testAReasonEchoingTheTokenIsScrubbed(): void
    {
        $result = (new FonnteDriver(self::TOKEN, self::client([[200, (string) json_encode(['status' => false, 'reason' => 'bad ' . self::TOKEN])]])))->send('6281234567890', 'Halo');

        $this->assertStringNotContainsString(self::TOKEN, (string) $result->error);
    }

    public function testFromSettingsNeedsAUsableToken(): void
    {
        setting('Pesan.fonnteToken', '');
        $this->assertNull(FonnteDriver::fromSettings());

        setting('Pesan.fonnteToken', 'bm90LWVuY3J5cHRlZA==');
        $this->assertNull(FonnteDriver::fromSettings());

        setting('Pesan.fonnteToken', SecretBox::seal(self::TOKEN));
        $client = self::client([[200, '{"status": true, "id": ["1"]}']]);
        $driver = FonnteDriver::fromSettings($client);

        $this->assertInstanceOf(FonnteDriver::class, $driver);
        $this->assertSame('fonnte', $driver->name());
        $driver->send('6281234567890', 'Halo');
        $this->assertSame(self::TOKEN, $client->requests[0]['options']['headers']['Authorization']);
    }
}
