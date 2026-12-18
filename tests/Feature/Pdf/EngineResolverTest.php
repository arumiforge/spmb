<?php

declare(strict_types=1);

use App\Pdf\Contracts\EngineSettings;
use App\Pdf\Engine;
use App\Pdf\EngineResolver;
use App\Pdf\PdfContext;

/**
 * @param  list<Engine>  $fallback
 * @param  list<Engine>  $allowed
 */
function engineResolver(?Engine $chosen, array $fallback, array $allowed): EngineResolver
{
    return new EngineResolver(new readonly class($chosen, $fallback, $allowed) implements EngineSettings
    {
        /**
         * @param  list<Engine>  $fallback
         * @param  list<Engine>  $allowed
         */
        public function __construct(private ?Engine $chosen, private array $fallback, private array $allowed) {}

        public function engineFor(string $documentType): ?Engine
        {
            return $this->chosen;
        }

        public function fallback(): array
        {
            return $this->fallback;
        }

        public function allowedEngines(): array
        {
            return $this->allowed;
        }

        public function gotenbergUrl(): string
        {
            return '';
        }
    });
}

it('puts the chosen engine first, then the fallback chain without repeats', function (): void {
    $resolver = engineResolver(Engine::Mpdf, [Engine::Gotenberg, Engine::Mpdf], Engine::cases());

    expect($resolver->chain('card', PdfContext::Download))->toBe([Engine::Mpdf, Engine::Gotenberg]);
});

it('never uses the browser engine as a fallback', function (): void {
    $resolver = engineResolver(Engine::Gotenberg, [Engine::Browser, Engine::Mpdf], Engine::cases());

    expect($resolver->chain('card', PdfContext::Download))->toBe([Engine::Gotenberg, Engine::Mpdf]);
});

it('keeps the chosen browser engine first for a download, with server engines behind it', function (): void {
    $resolver = engineResolver(Engine::Browser, [Engine::Gotenberg, Engine::Mpdf], Engine::cases());

    expect($resolver->chain('card', PdfContext::Download))->toBe([Engine::Browser, Engine::Gotenberg, Engine::Mpdf])
        ->and($resolver->chain('card', PdfContext::Bulk))->toBe([Engine::Gotenberg, Engine::Mpdf])
        ->and($resolver->chain('card', PdfContext::Email))->toBe([Engine::Gotenberg, Engine::Mpdf])
        ->and($resolver->chain('card', PdfContext::Archive))->toBe([Engine::Gotenberg, Engine::Mpdf]);
});

it('drops engines the plan does not allow', function (): void {
    $resolver = engineResolver(Engine::Gotenberg, [Engine::Gotenberg, Engine::Mpdf], [Engine::Mpdf]);

    expect($resolver->chain('card', PdfContext::Download))->toBe([Engine::Mpdf]);
});

it('picks any allowed engine, server first, when neither the choice nor the fallback is allowed', function (): void {
    expect(engineResolver(null, [], [Engine::Browser, Engine::Mpdf])->chain('card', PdfContext::Download))
        ->toBe([Engine::Mpdf])
        ->and(engineResolver(Engine::Gotenberg, [Engine::Gotenberg], [Engine::Browser])->chain('card', PdfContext::Download))
        ->toBe([Engine::Browser]);
});

it('returns no engine for a server-only context when the plan allows only the browser', function (): void {
    $resolver = engineResolver(Engine::Browser, [Engine::Gotenberg], [Engine::Browser]);

    expect($resolver->chain('card', PdfContext::Archive))->toBe([])
        ->and($resolver->chain('card', PdfContext::Bulk))->toBe([]);
});

it('returns no engine when the plan allows none', function (): void {
    expect(engineResolver(Engine::Gotenberg, [Engine::Gotenberg, Engine::Mpdf], [])->chain('card', PdfContext::Download))
        ->toBe([]);
});
