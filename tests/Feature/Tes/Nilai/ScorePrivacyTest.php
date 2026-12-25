<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\School;
use App\Modules\Kartu\Cards\CardDocument;
use App\Modules\Kartu\Cards\CardTokenService;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Tes\Enums\ResultStatus;
use App\Modules\Tes\Models\TestResult;
use App\Modules\Tes\Models\TestSummary;
use App\Modules\Tes\Scores\ScoreApproval;
use App\Pdf\PdfHtml;
use App\Platform\Modules\ModuleManager;
use Tests\Feature\Pendaftaran\Applicant\StatusFixtures;
use Tests\Support\Scores;
use Tests\Support\StaffAccounts;

require_once __DIR__.'/../../Pendaftaran/Applicant/Support.php';

/*
 * Test scores stay inside the staff pages in this stage (D-155, D-271): the status page, the private link, the card
 * check page and the card itself hold no component, value, note or total, whatever the status of the values, and
 * approving them does not change where the registration stands.
 */

const SCORE_MARKS = ['Baca Penanda', 'Istimewa Penanda', 'Hitung Penanda', '73,25', '73.25', 'Catatan penanda', 'Usulan penanda'];

/** An applicant with a number and a choice in the given status, an entry note and the committee's note. */
function scoredApplicant(ResultStatus $status): Registration
{
    $staff = StaffAccounts::make(SchoolRole::AdminSekolah)->id;
    [$session, [$registration]] = Scores::session(1, $staff);
    $number = Scores::component($session, 'Hitung Penanda', '1');
    $choice = Scores::gradeComponent($session, 'Baca Penanda', 'Istimewa Penanda', 'Cukup');
    Scores::enter($session, $registration, [$number->id => '73,25', $choice->id => 'Istimewa Penanda'], $staff, 'Catatan penanda');
    $approval = resolve(ScoreApproval::class);
    $approval->recommend($registration, 'Usulan penanda');

    if ($status !== ResultStatus::Draft) {
        $approval->approve(array_values(TestResult::query()->pluck('id')->all()), $staff);
    }

    if ($status === ResultStatus::Published) {
        TestResult::query()->update(['status' => ResultStatus::Published, 'published_at' => now()]);
        TestSummary::query()->update(['status' => ResultStatus::Published, 'published_at' => now()]);
    }

    return $registration->refresh();
}

beforeEach(function (): void {
    school('a');
    resolve(ModuleManager::class)->enable('tes');
});

it('shows no score to parents', function (ResultStatus $status): void {
    $registration = scoredApplicant($status);
    $link = aksesToken($registration);
    $card = resolve(CardTokenService::class)->tokenFor($registration);
    $html = resolve(PdfHtml::class)->render(resolve(CardDocument::class)->build($registration, $card));

    School::forgetCurrent();
    $pages = [
        'status page' => (string) StatusFixtures::as($registration)->get('http://a.test/cek-status/data')->assertOk()->getContent(),
        'private link' => (string) aksesGet('/tautan/'.$link)->assertRedirect()->getContent(),
        'card check' => (string) test()->get('http://a.test/kartu/'.$card->token)->assertOk()->getContent(),
        'card' => $html,
    ];

    foreach ($pages as $page => $content) {
        foreach (SCORE_MARKS as $mark) {
            expect(str_contains(html_entity_decode($content), $mark))->toBeFalse("The {$page} shows \"{$mark}\".");
        }
    }
})->with(ResultStatus::cases());

it('leaves the registration status alone', function (): void {
    $staff = StaffAccounts::make(SchoolRole::AdminSekolah)->id;
    [$session, [$registration]] = Scores::session(1, $staff);
    $before = $registration->refresh()->status;
    $component = Scores::component($session, 'Akademik', '1');
    Scores::enter($session, $registration, [$component->id => '100'], $staff);
    resolve(ScoreApproval::class)->approve([Scores::result($registration, $component)->id], $staff);

    expect($registration->refresh()->status)->toBe($before);
});
