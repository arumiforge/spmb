<?php

declare(strict_types=1);

use App\Models\User;
use App\Platform\Audit\ActorResolver;
use App\Platform\Audit\AuditEvent;
use App\Platform\Audit\AuditLogger;
use App\Platform\Audit\Contracts\AuditActor;
use App\Platform\Audit\Contracts\AuditActorResolver;
use App\Platform\Audit\Contracts\AuditActorType;
use App\Platform\Audit\Models\AuditLog;
use App\Platform\Audit\RequestContext;
use Illuminate\Console\Events\CommandFinished;
use Illuminate\Console\Events\CommandStarting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;
use Tests\Support\Audit\PlatformUserStub;

function actors(): AuditActorResolver
{
    return resolve(AuditActorResolver::class);
}

it('is one scoped instance per request or job', function (): void {
    expect(actors())->toBeInstanceOf(ActorResolver::class)
        ->and(actors())->toBe(resolve(ActorResolver::class));

    $before = actors();
    app()->forgetScopedInstances();

    expect(actors())->not->toBe($before);
});

it('nests actingAs and restores the previous actor, also after an exception', function (): void {
    $outer = AuditActor::user(1, 'Satu');
    $inner = AuditActor::system('impor');

    $seen = actors()->actingAs($outer, function () use ($inner): array {
        $nested = actors()->actingAs($inner, fn (): AuditActor => actors()->current());

        try {
            actors()->actingAs($inner, fn (): never => throw new RuntimeException('gagal'));
        } catch (RuntimeException) {
        }

        return [$nested, actors()->current()];
    });

    expect($seen)->toBe([$inner, $outer])
        ->and(actors()->current()->type)->toBe(AuditActorType::Console);
});

it('uses the signed-in user', function (): void {
    $user = (new User)->forceFill(['id' => 12, 'name' => 'Bu Sari']);
    $this->actingAs($user);

    expect(actors()->current())->toEqual(AuditActor::user(12, 'Bu Sari'));
});

it('lets the authenticated model name a platform user', function (): void {
    $this->actingAs((new PlatformUserStub)->forceFill(['id' => 3, 'name' => 'Staf Arumi']));

    expect(actors()->current())->toEqual(AuditActor::platformUser(3, 'Staf Arumi'));
});

it('names the running console command', function (): void {
    $input = new ArrayInput([]);
    $output = new NullOutput;

    event(new CommandStarting('spmb:impor', $input, $output));
    $during = actors()->current();
    event(new CommandFinished('spmb:impor', $input, $output, 0));

    expect($during)->toEqual(AuditActor::console('spmb:impor'))
        ->and(actors()->current())->toEqual(AuditActor::console());
});

it('records request id, IP address and user agent of a web request; a visitor without an account is a guest', function (): void {
    school('a');
    Route::get('/audit-test-probe', function (): string {
        resolve(AuditLogger::class)->school(AuditEvent::Created, 'thing', 1, null, null);

        return 'ok';
    });

    $this->withHeaders(['X-Request-Id' => 'req-123', 'User-Agent' => 'Peramban Uji'])
        ->get('http://a.test/audit-test-probe')
        ->assertOk();

    school('a');
    $log = AuditLog::query()->firstOrFail();
    expect($log->request_id)->toBe('req-123')
        ->and($log->ip_address)->toBe('127.0.0.1')
        ->and($log->user_agent)->toBe('Peramban Uji')
        ->and($log->actor_type)->toBe(AuditActorType::Guest)
        ->and($log->actor_id)->toBeNull()
        ->and($log->actor_name)->toBeNull();
});

it('ignores a request id header that is not a plain token', function (): void {
    $context = new RequestContext;
    $context->capture(Request::create('/', 'GET', server: ['HTTP_X_REQUEST_ID' => "bad id\n"]));

    expect($context->requestId())->not->toContain(' ')
        ->and($context->isHttp())->toBeTrue();
});
