<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Billing\Models\Payment;
use App\Central\Billing\Payments\ProofStorage;
use App\Central\Models\PlatformUser;
use App\Central\Models\School;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Feature\Central\Billing\Payments\Support\PaymentFixtures;
use Tests\Feature\Pdf\Support\FakePdfDriver;
use Tests\Support\StaffAccounts;

/**
 * Payments and proofs (R9, D-233): a school's Super Admin sees and sends only its own invoices and payments, the
 * proof lands only on that school's private disk, the Platform Admin streams a proof from the owning school's disk
 * on central hosts only, and none of it leaves a school current.
 */
beforeEach(function (): void {
    FakePdfDriver::bind();
    $this->travelTo(CarbonImmutable::parse('2027-03-20 10:00:00'));
});

$b1IsoProofs = static fn (School $school): array => $school->execute(
    static fn (): array => Storage::disk('school')->allFiles(ProofStorage::FOLDER),
);

it('keeps a school\'s Super Admin to its own invoices, payments and proofs', function () use ($b1IsoProofs): void {
    $schoolA = school('a');
    $ownerA = StaffAccounts::make(SchoolRole::SuperAdmin);
    $schoolB = school('b', makeCurrent: false);
    School::forgetCurrent();
    PaymentFixtures::subscription($schoolA);
    $paymentB = PaymentFixtures::pending(PaymentFixtures::subscription($schoolB, planCode: 'lengkap'));

    foreach ([1, 2] as $_) {
        $this->actingAs($ownerA, 'web')->get('http://a.test/langganan')
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page->has('invoices', 0)->has('payments', 0)->where('hasPending', false));
        $this->actingAs($ownerA, 'web')->get('http://a.test/langganan/kuitansi/'.$paymentB->id.'/pdf')->assertNotFound();
        $this->actingAs($ownerA, 'web')->get('http://a.test/langganan/tagihan/'.$paymentB->invoice_id.'/pdf')->assertNotFound();
        $this->actingAs($ownerA, 'web')->get('http://a.test/pembayaran/'.$paymentB->id.'/bukti/'.$paymentB->proofs()->sole()->id)->assertNotFound();
        expect(School::current())->toBeNull();
    }

    $this->actingAs($ownerA, 'web')->post('http://a.test/langganan/pembayaran', [
        'amount' => '1200000', 'paid_on' => '2027-03-19', 'method' => 'transfer', 'proof' => PaymentFixtures::png(),
    ])->assertRedirect('/langganan');

    $paymentA = Payment::query()->where('school_id', $schoolA->id)->sole();
    $pathA = $paymentA->proofs()->sole()->path;
    expect($paymentA->subscription_id)->not->toBe($paymentB->subscription_id)
        ->and($b1IsoProofs($schoolA))->toBe([$pathA])
        ->and($b1IsoProofs($schoolB))->toBe([$paymentB->proofs()->sole()->path])
        ->and(School::current())->toBeNull();
});

it('streams a proof from the owning school\'s disk for the Platform Admin, on central hosts only', function () use ($b1IsoProofs): void {
    $schoolA = school('a');
    $ownerA = StaffAccounts::make(SchoolRole::SuperAdmin);
    $schoolB = school('b', makeCurrent: false);
    School::forgetCurrent();
    $paymentA = PaymentFixtures::pending(PaymentFixtures::subscription($schoolA));
    $paymentB = PaymentFixtures::pending(PaymentFixtures::subscription($schoolB, planCode: 'lengkap'));
    $proofA = $paymentA->proofs()->sole();
    $proofB = $paymentB->proofs()->sole();
    $admin = PlatformUser::factory()->twoFactor()->create();

    // Staff first: the test client keeps the last guard user.
    $this->actingAs($ownerA, 'web')->get('http://a.test/pembayaran')->assertNotFound();

    foreach ([$proofA, $proofB, $proofA] as $proof) {
        $response = $this->actingAs($admin, 'platform')->get('http://localhost/pembayaran/'.$proof->payment_id.'/bukti/'.$proof->id);
        $response->assertOk();
        expect(hash('sha256', (string) $response->getContent()))->toBe($proof->sha256)
            ->and(School::current())->toBeNull();
    }

    $this->actingAs($admin, 'platform')->get('http://localhost/pembayaran/'.$paymentA->id.'/bukti/'.$proofB->id)->assertNotFound();

    // A proof row that points into another school's folder is never served.
    $proofB->forceFill(['school_id' => $schoolA->id])->saveQuietly();
    expect(resolve(ProofStorage::class)->read($proofB->fresh() ?? $proofB))->toBeNull()
        ->and($b1IsoProofs($schoolA))->toBe([$proofA->path])
        ->and(School::current())->toBeNull();
});

it('keeps the payment routes off the other host', function (): void {
    $schoolA = school('a', makeCurrent: false);
    School::forgetCurrent();
    $payment = PaymentFixtures::pending(PaymentFixtures::subscription($schoolA));
    $admin = PlatformUser::factory()->twoFactor()->create();

    $onSchoolHost = $this->actingAs($admin, 'platform')->post('http://a.test/pembayaran/'.$payment->id.'/terima');
    $onCentralHost = $this->actingAs($admin, 'platform')->post('http://localhost/langganan/pembayaran');

    expect($onSchoolHost->status())->toBeIn([302, 404])
        ->and($onCentralHost->status())->toBeIn([302, 404, 405])
        ->and($payment->fresh()?->status->value)->toBe('pending')
        ->and(Payment::query()->count())->toBe(1)
        ->and(School::current())->toBeNull();
});
