<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->withoutVite();
    config(['app.debug' => false]);

    Route::middleware(['web', 'school'])->group(function (): void {
        Route::get('/coba/403', fn () => abort(403));
        Route::get('/coba/500', fn (): never => throw new RuntimeException('boom'));
        Route::get('/coba/503', fn () => abort(503));
    });
});

it('shows the school error page for errors on a school site', function (string $path, int $status): void {
    school('a', makeCurrent: false);

    $this->get('http://a.test'.$path)
        ->assertStatus($status)
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Error', shouldExist: false)
            ->where('status', $status)
            ->where('school.name', 'Sekolah A')
            ->has('t.Error.'.$status.'.title')
            ->etc());
})->with([
    'not found' => ['/tidak-ada', 404],
    'forbidden' => ['/coba/403', 403],
    'server error' => ['/coba/500', 500],
    'maintenance' => ['/coba/503', 503],
]);

it('keeps the debug page for a server error while debugging', function (): void {
    school('a', makeCurrent: false);
    config(['app.debug' => true]);

    $response = $this->get('http://a.test/coba/500')->assertStatus(500);

    expect($response->headers->get('X-Inertia'))->toBeNull()
        ->and($response->getContent())->not->toContain('data-page="app"');
});

it('answers JSON requests with JSON', function (): void {
    school('a', makeCurrent: false);

    $this->getJson('http://a.test/tidak-ada')
        ->assertNotFound()
        ->assertJsonStructure(['message']);
});

it('keeps the neutral page on an unknown host', function (): void {
    $this->get('http://unknown.test/tidak-ada')
        ->assertNotFound()
        ->assertSee('Sekolah tidak ditemukan');
});
