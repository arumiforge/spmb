<?php

declare(strict_types=1);

namespace App\Central\Domains\Http;

use App\Central\Domains\Cloudflare\CloudflareConfig;
use App\Central\Domains\Cloudflare\CloudflareException;
use App\Central\Domains\Copy;
use App\Central\Domains\DomainChecker;
use App\Central\Domains\DomainConnector;
use App\Central\Domains\DomainPresenter;
use App\Central\Domains\DomainProof;
use App\Central\Models\Domain;
use App\Central\Models\School;
use App\Platform\Audit\AuditEvent;
use App\Platform\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Domains of a school (`/sekolah/{school}/domain` on the central hosts, Platform Admin, D-166, D-220): the
 * checklist with its history, "Periksa sekarang", "Hubungkan lewat Cloudflare", add a domain, make one primary and
 * remove one that is not primary. Every change is written to the central audit log with the school's id.
 *
 * Redirects use paths: the routes are named on the first central host only.
 */
final readonly class DomainController
{
    public function __construct(
        private AuditLogger $audit,
        private CloudflareConfig $cloudflare,
    ) {}

    public function index(School $school): Response
    {
        return Inertia::render('Platform/Domain/Index', [
            'title' => Copy::get('title'),
            'description' => Copy::get('description', ['name' => $school->name]),
            'breadcrumbs' => [
                ['label' => Copy::get('schools'), 'url' => '/sekolah'],
                ['label' => $school->name, 'url' => '/sekolah/'.$school->slug],
                ['label' => Copy::get('title')],
            ],
            'school' => ['slug' => $school->slug, 'name' => $school->name],
            'cloudflare' => [
                'configured' => $this->cloudflare->configured(),
                'target' => $this->cloudflare->tunnelTarget(),
            ],
            'proofPath' => DomainProof::PATH,
            'domains' => DomainPresenter::domains($school),
        ]);
    }

    public function store(AddDomainRequest $request, School $school): RedirectResponse
    {
        $domain = DB::connection('central')->transaction(function () use ($request, $school): Domain {
            $domain = $school->domains()->create([
                'host' => $request->host(),
                'is_primary' => ! $school->domains()->exists(),
            ]);
            $this->audit->central(AuditEvent::Created, $domain->getMorphClass(), $domain->id, null, [
                'host' => $domain->host,
                'is_primary' => $domain->is_primary,
            ], $school->id);

            return $domain;
        });

        Inertia::flash('success', Copy::get('flash.added', ['host' => $domain->host]));

        return redirect(self::path($school));
    }

    public function check(DomainChecker $checker, School $school, Domain $domain): RedirectResponse
    {
        $domain->setRelation('school', $school);
        $check = $checker->check($domain);

        Inertia::flash($check->ok ? 'success' : 'error', Copy::get($check->ok ? 'flash.checkOk' : 'flash.checkFailed', ['host' => $domain->host]));

        return redirect(self::path($school));
    }

    public function connect(DomainConnector $connector, School $school, Domain $domain): RedirectResponse
    {
        try {
            $line = $connector->connect($domain);
        } catch (CloudflareException $exception) {
            Inertia::flash('error', Copy::get('flash.connectFailed', ['host' => $domain->host, 'reason' => $exception->getMessage()]));

            return redirect(self::path($school));
        }

        if ($this->cloudflare->configured()) {
            $this->audit->central(AuditEvent::Updated, $domain->getMorphClass(), $domain->id, null, ['cloudflare' => $line], $school->id);
        }

        Inertia::flash('success', $line);

        return redirect(self::path($school));
    }

    public function primary(School $school, Domain $domain): RedirectResponse
    {
        if (! $domain->is_primary) {
            DB::connection('central')->transaction(function () use ($school, $domain): void {
                $previous = $school->domains()->where('is_primary', true)->lockForUpdate()->get();

                foreach ($previous as $old) {
                    $old->forceFill(['is_primary' => false])->save();
                    $this->audit->central(AuditEvent::Updated, $old->getMorphClass(), $old->id, ['is_primary' => true], ['is_primary' => false], $school->id);
                }

                $domain->forceFill(['is_primary' => true])->save();
                $this->audit->central(AuditEvent::Updated, $domain->getMorphClass(), $domain->id, ['is_primary' => false], ['is_primary' => true], $school->id);
            });
        }

        Inertia::flash('success', Copy::get('flash.primary', ['host' => $domain->host]));

        return redirect(self::path($school));
    }

    public function destroy(School $school, Domain $domain): RedirectResponse
    {
        if ($domain->is_primary) {
            Inertia::flash('error', Copy::get('flash.primaryKept', ['host' => $domain->host]));

            return redirect(self::path($school));
        }

        DB::connection('central')->transaction(function () use ($school, $domain): void {
            $domain->delete();
            $this->audit->central(AuditEvent::Deleted, $domain->getMorphClass(), $domain->id, [
                'host' => $domain->host,
                'is_primary' => false,
            ], null, $school->id);
        });

        Inertia::flash('success', Copy::get('flash.removed', ['host' => $domain->host]));

        return redirect(self::path($school));
    }

    public static function path(School $school): string
    {
        return '/sekolah/'.$school->slug.'/domain';
    }
}
