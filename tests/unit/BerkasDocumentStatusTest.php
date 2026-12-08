<?php

declare(strict_types=1);

use CodeIgniter\Test\CIUnitTestCase;
use Modules\Berkas\Services\DocumentStatus;

/**
 * Document area of a registration (D-118, D-127): only required types due for the registration's
 * method count; types due at re-registration leave it "to_follow".
 *
 * @internal
 */
final class BerkasDocumentStatusTest extends CIUnitTestCase
{
    /**
     * Type 1: photo (upload, due at registration); 2: KK (paper, at re-registration when self-registered);
     * 3: optional; 4: not asked when self-registered.
     *
     * @return list<array<string, mixed>>
     */
    private function types(): array
    {
        return [
            ['id' => 1, 'is_required' => 1, 'due_self' => 'registration', 'due_assisted' => 'registration'],
            ['id' => 2, 'is_required' => 1, 'due_self' => 'reregistration', 'due_assisted' => 'registration'],
            ['id' => 3, 'is_required' => 0, 'due_self' => 'registration', 'due_assisted' => 'registration'],
            ['id' => 4, 'is_required' => 1, 'due_self' => 'none', 'due_assisted' => 'registration'],
        ];
    }

    /**
     * @param array<int, string> $statuses type id => status
     *
     * @return array<int, array<string, mixed>>
     */
    private function docs(array $statuses): array
    {
        $docs = [];

        foreach ($statuses as $typeId => $status) {
            $docs[$typeId] = ['document_type_id' => $typeId, 'status' => $status];
        }

        return $docs;
    }

    public function testNothingHandedInIsIncomplete(): void
    {
        $this->assertSame('incomplete', DocumentStatus::compute($this->types(), [], 'mandiri'));
    }

    public function testSelfRegisteredWithAcceptedPhotoWaitsForPapersAtReregistration(): void
    {
        $this->assertSame('to_follow', DocumentStatus::compute($this->types(), $this->docs([1 => 'diterima']), 'mandiri'));
    }

    public function testAssistedNeedsThePapersNow(): void
    {
        $this->assertSame('incomplete', DocumentStatus::compute($this->types(), $this->docs([1 => 'diterima']), 'dibantu'));
        $this->assertSame('complete', DocumentStatus::compute($this->types(), $this->docs([1 => 'diterima', 2 => 'diterima', 4 => 'diterima']), 'dibantu'));
    }

    public function testUploadWaitingForACheckIsPending(): void
    {
        $this->assertSame('pending', DocumentStatus::compute($this->types(), $this->docs([1 => 'diunggah']), 'mandiri'));
        $this->assertSame('pending', DocumentStatus::compute($this->types(), $this->docs([1 => 'diterima', 2 => 'diterima', 3 => 'diunggah']), 'mandiri'));
    }

    public function testRejectedOrNeedsFixingIsIncomplete(): void
    {
        $this->assertSame('incomplete', DocumentStatus::compute($this->types(), $this->docs([1 => 'perlu_diperbaiki']), 'mandiri'));
        $this->assertSame('incomplete', DocumentStatus::compute($this->types(), $this->docs([1 => 'ditolak']), 'mandiri'));
    }

    public function testAllAcceptedIsComplete(): void
    {
        $this->assertSame('complete', DocumentStatus::compute($this->types(), $this->docs([1 => 'diterima', 2 => 'diterima']), 'mandiri'));
    }

    public function testPaperAcceptedInAnEarlierRegistrationIsNotAskedAgain(): void
    {
        $this->assertSame('complete', DocumentStatus::compute($this->types(), $this->docs([1 => 'diterima']), 'mandiri', [2]));
        $this->assertSame('complete', DocumentStatus::compute($this->types(), $this->docs([1 => 'diterima']), 'dibantu', [2, 4]));
    }
}
