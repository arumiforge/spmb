<?php

declare(strict_types=1);

use App\Platform\Plans\PlanLimitKey;
use App\Platform\Plans\PlanLimitKind;

it('parses keys with or without the plan prefix', function (): void {
    expect(PlanLimitKey::parse('plan.modules'))->toBe(PlanLimitKey::Modules)
        ->and(PlanLimitKey::parse('applicants_per_year'))->toBe(PlanLimitKey::ApplicantsPerYear)
        ->and(PlanLimitKey::parse(PlanLimitKey::Domains))->toBe(PlanLimitKey::Domains)
        ->and(fn (): PlanLimitKey => PlanLimitKey::parse('plan.unknown'))->toThrow(InvalidArgumentException::class);
});

it('has a default, a kind and an Indonesian refusal for every key', function (PlanLimitKey $key): void {
    $default = $key->default();

    match ($key->kind()) {
        PlanLimitKind::Count => expect($default === null || is_int($default))->toBeTrue(),
        PlanLimitKind::List => expect($default === null || array_is_list($default))->toBeTrue(),
        PlanLimitKind::Flag => expect($default)->toBeBool(),
    };

    expect($key->refusal())->not->toBeEmpty()->not->toContain($key->value);
})->with(PlanLimitKey::cases());

it('leaves applicants and modules unlimited by default', function (): void {
    expect(PlanLimitKey::ApplicantsPerYear->default())->toBeNull()
        ->and(PlanLimitKey::Modules->default())->toBeNull()
        ->and(PlanLimitKey::Modules->kind())->toBe(PlanLimitKind::List);
});
