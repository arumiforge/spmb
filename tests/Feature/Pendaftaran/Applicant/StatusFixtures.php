<?php

declare(strict_types=1);

namespace Tests\Feature\Pendaftaran\Applicant;

use App\Central\Models\School;
use App\Modules\Pendaftaran\Applicant\Session\ApplicantSession;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pengaturan\Enums\DocumentDue;
use App\Modules\Pengaturan\Enums\DocumentKind;
use App\Modules\Pengaturan\Models\DocumentType;
use Closure;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Pest\Support\HigherOrderTapProxy;
use Spatie\Multitenancy\Events\MadeTenantCurrentEvent;
use Tests\TestCase;

/**
 * Applicant sessions and document types for the status page tests (R12, D-246). `withSession()` does not reach a
 * school host (the session store is rebuilt once the school is current), so the access is granted right after the
 * host's school becomes current, with ApplicantSession::grant() like Cek Status does.
 */
final class StatusFixtures
{
    private static ?Closure $session = null;

    /**
     * The next requests carry an applicant session for `$registration` (or none), with these flashed values.
     *
     * @param  array<string, mixed>  $flash
     */
    public static function as(?Registration $registration, array $flash = []): TestCase
    {
        $id = $registration?->id;

        return self::with($id === null ? null : static function () use ($id, $flash): void {
            $registration = Registration::query()->findOrFail($id);
            resolve(ApplicantSession::class)->grant($registration);

            foreach ($flash as $key => $value) {
                resolve('session.store')->flash($key, $value);
            }
        });
    }

    /**
     * Each school's host carries an applicant session for its own registration (keyed by school key), for tests
     * that alternate hosts in one process (Octane).
     *
     * @param  array<string, int>  $registrations
     */
    public static function perSchool(array $registrations): TestCase
    {
        return self::with(static function () use ($registrations): void {
            $school = School::current();
            $id = $school instanceof School ? ($registrations[self::schoolKey($school)] ?? null) : null;

            if ($id !== null) {
                resolve(ApplicantSession::class)->grant(Registration::query()->findOrFail($id));
            }
        });
    }

    /**
     * The next requests carry these raw session values (expired access, another school's access).
     *
     * @param  array<string, mixed>  $values
     */
    public static function raw(array $values): TestCase
    {
        return self::with(static function () use ($values): void {
            foreach ($values as $key => $value) {
                resolve('session.store')->put($key, $value);
            }
        });
    }

    /**
     * The Cek Status page the applicant is sent to without access (a stand-in while that route is not registered).
     */
    public static function statusRoute(): void
    {
        if (Route::has('cek-status')) {
            return;
        }

        Route::middleware(['web', 'school'])->get('cek-status', static fn (): string => 'cek-status')->name('cek-status');
        Route::getRoutes()->refreshNameLookups();
    }

    /** The key ApplicantSession stores for `$school`. */
    public static function schoolKey(School $school): string
    {
        $key = $school->getKey();

        return is_scalar($key) ? (string) $key : '';
    }

    /**
     * An upload type asked at registration (self-registered and assisted).
     *
     * @param  array<string, mixed>  $attributes
     */
    public static function uploadType(array $attributes = []): DocumentType
    {
        return DocumentType::factory()->create([
            'kind' => DocumentKind::Upload,
            'in_form' => true,
            'is_active' => true,
            'due_self' => DocumentDue::Registration,
            'due_assisted' => DocumentDue::Registration,
            'extensions' => 'pdf,jpg,png',
            'max_size_kb' => 2048,
            ...$attributes,
        ]);
    }

    private static function with(?Closure $session): TestCase
    {
        self::$session = $session;
        $app = app();

        if (! $app->bound(self::class.'.listening')) {
            $app->instance(self::class.'.listening', true);
            Event::listen(MadeTenantCurrentEvent::class, static function (): void {
                if (self::$session instanceof Closure) {
                    (self::$session)();
                }
            });
        }

        School::forgetCurrent();
        $test = test();
        $test = $test instanceof HigherOrderTapProxy ? $test->target : $test;
        assert($test instanceof TestCase);

        return $test;
    }
}
