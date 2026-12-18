<?php

declare(strict_types=1);

use App\Central\Models\School;
use App\Tenancy\DomainSchoolFinder;
use Illuminate\Http\Request;

it('finds no school on a central host', function (): void {
    school('a', makeCurrent: false);

    $finder = resolve(DomainSchoolFinder::class);

    expect($finder->findForRequest(Request::create('http://localhost/')))->toBeNull()
        ->and($finder->isCentralHost('LOCALHOST'))->toBeTrue()
        ->and($finder->isCentralHost('a.test'))->toBeFalse();
});

it('finds the school of a school host, whatever the letter case', function (): void {
    $a = school('a', makeCurrent: false);
    school('b', makeCurrent: false);

    $finder = resolve(DomainSchoolFinder::class);

    expect($finder->findForRequest(Request::create('http://a.test/'))?->id)->toBe($a->id)
        ->and($finder->findForHost('A.Test.')?->id)->toBe($a->id);
});

it('finds no school for an unknown host', function (): void {
    expect(resolve(DomainSchoolFinder::class)->findForHost('unknown.test'))->toBeNull();
});

it('answers an unknown host with a neutral 404 page', function (): void {
    $this->get('http://unknown.test/')
        ->assertNotFound()
        ->assertSee('Sekolah tidak ditemukan');

    expect(School::current())->toBeNull();
});

it('serves the platform page on central hosts and the school page on school hosts', function (): void {
    $this->withoutVite();
    school('a', makeCurrent: false);

    $this->get('http://localhost/')->assertOk()->assertViewIs('app')->assertSee('Platform\\/Landing', false);
    $this->get('http://localhost/masuk')->assertOk()->assertViewIs('app')->assertSee('Auth\\/Masuk', false);
    $this->get('http://a.test/')->assertOk()->assertViewIs('app');
});

it('serves school routes only on school hosts', function (): void {
    school('a', makeCurrent: false);

    $this->get('http://localhost/_probe')->assertNotFound()->assertSee('Sekolah tidak ditemukan');
    $this->get('http://a.test/_probe')->assertOk()->assertJsonPath('school', 'a');
});
