<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Modules\Pengaturan\Actions\DiscardFormDraft;
use App\Modules\Pengaturan\Actions\EnsureStandardForm;
use App\Modules\Pengaturan\Actions\PublishForm;
use App\Modules\Pengaturan\Actions\SaveFormDraft;
use App\Modules\Pengaturan\Enums\FormStatus;
use App\Modules\Pengaturan\Forms\FormDefinitionValidator;
use App\Modules\Pengaturan\Forms\StandardForm;
use App\Modules\Pengaturan\Models\FormDefinition;
use App\Platform\Audit\AuditEvent;
use App\Platform\Audit\Models\AuditLog;
use Illuminate\Database\QueryException;
use Illuminate\Validation\ValidationException;
use Tests\Support\StaffAccounts;

/**
 * Form versions (D-228): one draft, one published version, old versions kept, every change audited.
 */
beforeEach(function (): void {
    school('a');
});

/**
 * @return list<string>
 */
function formulirAuditEvents(FormDefinition $form): array
{
    return AuditLog::query()
        ->where('auditable_type', $form->getMorphClass())
        ->where('auditable_id', (string) $form->id)
        ->orderBy('id')
        ->pluck('event')
        ->map(static fn (mixed $event): string => $event instanceof AuditEvent ? $event->value : (string) $event)
        ->all();
}

/**
 * @return array<string, mixed>
 */
function formulirChanged(): array
{
    $definition = StandardForm::definition();
    $definition['steps'][0]['sections'][0]['fields'][7]['mode'] = 'required';
    $definition['steps'][0]['sections'][0]['fields'][] = [
        'key' => 'hobby', 'custom' => true, 'type' => 'text', 'mode' => 'optional', 'label' => ['id' => 'Hobi', 'en' => 'Hobby'],
    ];

    return $definition;
}

it('publishes the standard form for a school without one, once', function (): void {
    $form = resolve(EnsureStandardForm::class)->handle();

    expect($form->version)->toBe(1)
        ->and($form->status)->toBe(FormStatus::Published)
        ->and($form->published_at)->not->toBeNull()
        ->and(StandardForm::matches($form->definition))->toBeTrue()
        ->and(resolve(EnsureStandardForm::class)->handle()->is($form))->toBeTrue()
        ->and(FormDefinition::query()->count())->toBe(1)
        ->and(formulirAuditEvents($form))->toBe([AuditEvent::Created->value]);
});

it('starts a draft as a copy of the published form', function (): void {
    $draft = resolve(SaveFormDraft::class)->handle();

    expect($draft->status)->toBe(FormStatus::Draft)
        ->and($draft->version)->toBe(2)
        ->and($draft->definition)->toBe(FormDefinitionValidator::normalise(FormDefinition::published()?->definition ?? []))
        ->and(resolve(SaveFormDraft::class)->handle()->is($draft))->toBeTrue();
});

it('keeps one draft and replaces its definition', function (): void {
    $first = resolve(SaveFormDraft::class)->handle(StandardForm::definition());
    $second = resolve(SaveFormDraft::class)->handle(formulirChanged());

    expect($second->is($first))->toBeTrue()
        ->and(FormDefinition::query()->where('status', FormStatus::Draft)->count())->toBe(1)
        ->and($second->definition)->toBe(FormDefinitionValidator::normalise(formulirChanged()))
        ->and(formulirAuditEvents($second))->toBe([AuditEvent::Created->value, AuditEvent::Updated->value]);
});

it('refuses an invalid draft with friendly messages', function (): void {
    $definition = StandardForm::definition();
    $definition['steps'][0]['sections'][0]['fields'][0]['mode'] = 'hidden';

    try {
        resolve(SaveFormDraft::class)->handle($definition);
        $this->fail('The draft should be refused.');
    } catch (ValidationException $exception) {
        expect($exception->errors())->toHaveKey('definition.steps.0.sections.0.fields.0.mode')
            ->and($exception->errors()['definition.steps.0.sections.0.fields.0.mode'][0])->toBe('"Nama lengkap" selalu wajib diisi calon murid.');
    }

    expect(FormDefinition::draft())->toBeNull();
});

it('publishes the draft and keeps the old version', function (): void {
    $user = StaffAccounts::make(SchoolRole::SuperAdmin);
    $old = resolve(EnsureStandardForm::class)->handle();
    resolve(SaveFormDraft::class)->handle(formulirChanged());

    $published = resolve(PublishForm::class)->handle($user);

    expect($published->version)->toBe(2)
        ->and($published->status)->toBe(FormStatus::Published)
        ->and($published->published_by)->toBe($user->id)
        ->and($published->publisher?->is($user))->toBeTrue()
        ->and($old->refresh()->status)->toBe(FormStatus::Archived)
        ->and(FormDefinition::published()?->is($published))->toBeTrue()
        ->and(FormDefinition::draft())->toBeNull()
        ->and(formulirAuditEvents($old))->toBe([AuditEvent::Created->value, AuditEvent::Updated->value])
        ->and(formulirAuditEvents($published))->toBe([AuditEvent::Created->value, AuditEvent::Updated->value]);
});

it('refuses to publish without a draft', function (): void {
    resolve(PublishForm::class)->handle();
})->throws(ValidationException::class);

it('discards the draft and keeps the published form', function (): void {
    $draft = resolve(SaveFormDraft::class)->handle();

    expect(resolve(DiscardFormDraft::class)->handle())->toBeTrue()
        ->and(resolve(DiscardFormDraft::class)->handle())->toBeFalse()
        ->and(FormDefinition::draft())->toBeNull()
        ->and(FormDefinition::published()?->version)->toBe(1)
        ->and(formulirAuditEvents($draft))->toBe([AuditEvent::Created->value, AuditEvent::Deleted->value])
        ->and(resolve(SaveFormDraft::class)->handle()->version)->toBe(2);
});

it('allows only one published form and one draft in the database', function (): void {
    FormDefinition::factory()->create();
    FormDefinition::factory()->create(['version' => 2]);
})->throws(QueryException::class);

it('allows only one draft in the database', function (): void {
    FormDefinition::factory()->draft(2)->create();
    FormDefinition::factory()->draft(3)->create();
})->throws(QueryException::class);
