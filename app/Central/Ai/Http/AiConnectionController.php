<?php

declare(strict_types=1);

namespace App\Central\Ai\Http;

use App\Central\Ai\AiConnections;
use App\Central\Ai\AiCopy;
use App\Central\Ai\AiGateway;
use App\Central\Ai\Models\AiConnection;
use App\Central\Models\PlatformUser;
use App\Central\Settings\Http\PlatformSettingsController;
use App\Platform\Settings\Contracts\PlatformSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Number;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Koneksi AI" (D-278): the AI connections all schools share, on the central hosts only (guard platform, active
 * Platform Admin; two-step verification is required for every one of them, EnsureTwoFactorEnrolled). Keys are
 * write-only: no prop, flash, error or log ever holds one.
 *
 * Services are injected per action: Octane keeps controller instances, and the settings store is scoped to a request.
 */
final readonly class AiConnectionController
{
    public const string PATH = '/koneksi-ai';

    public function index(Request $request, PlatformSettings $settings): Response
    {
        self::authorize($request);

        return Inertia::render('Platform/KoneksiAi/Index', [
            'title' => AiCopy::get('title'),
            'description' => AiCopy::get('description'),
            'enabled' => $settings->get('platform.ai.enabled') === true,
            'connections' => AiConnection::query()->orderBy('sort_order')->orderBy('id')->get()
                ->map(AiConnectionPresenter::row(...))->all(),
            'providers' => AiConnectionPresenter::providers(),
            'restMinutes' => AiGateway::REST_MINUTES,
            'actions' => [
                'store' => self::PATH,
                'reorder' => self::PATH.'/urutan',
                'settings' => PlatformSettingsController::PATH.'#pengaturan-ai',
            ],
        ]);
    }

    public function store(SaveAiConnectionRequest $request, AiConnections $connections): RedirectResponse
    {
        self::authorize($request);

        $connection = $connections->create($request->fields(), $request->newKey());

        return self::back('added', $connection);
    }

    public function update(SaveAiConnectionRequest $request, AiConnections $connections, AiConnection $connection): RedirectResponse
    {
        self::authorize($request);

        $connections->update($connection, $request->fields(), $request->newKey());

        return self::back($connection->wasChanged('api_key') ? 'keyReplaced' : 'saved', $connection);
    }

    public function destroy(Request $request, AiConnection $connection): RedirectResponse
    {
        self::authorize($request);

        $connection->delete();

        return self::back('deleted', $connection);
    }

    public function reorder(Request $request, AiConnections $connections): RedirectResponse
    {
        self::authorize($request);

        $message = AiCopy::get('validation.order');
        $data = $request->validate(
            ['ids' => ['required', 'array', 'list', 'max:500'], 'ids.*' => ['integer', 'distinct']],
            ['ids' => $message, 'ids.*' => $message],
        );
        $ids = is_array($data['ids'] ?? null) ? $data['ids'] : [];
        $connections->reorder(array_values(array_map(static fn (mixed $id): int => is_numeric($id) ? (int) $id : 0, $ids)));

        return redirect(self::PATH);
    }

    /** One tiny question to the service; the result is shown on the connection itself. */
    public function test(Request $request, AiGateway $gateway, AiConnection $connection): RedirectResponse
    {
        self::authorize($request);

        $started = microtime(true);
        $error = $gateway->test($connection);
        $seconds = (string) Number::format(microtime(true) - $started, maxPrecision: 1, locale: 'id');

        Inertia::flash('aiTest', [
            'id' => $connection->id,
            'ok' => $error === null,
            'message' => $error === null
                ? AiCopy::get('test.ok', ['seconds' => $seconds])
                : AiCopy::get('test.failed', ['seconds' => $seconds]),
            'detail' => $error,
        ]);

        return redirect(self::PATH);
    }

    private static function authorize(Request $request): void
    {
        $user = $request->user();
        abort_unless($user instanceof PlatformUser && $user->isActive(), 403);
    }

    private static function back(string $message, AiConnection $connection): RedirectResponse
    {
        Inertia::flash('success', AiCopy::get('flash.'.$message, ['name' => $connection->name]));

        return redirect(self::PATH);
    }
}
