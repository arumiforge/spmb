<?php

declare(strict_types=1);

namespace Tests\Browser\Fixtures;

use App\Console\Commands\Testing\BrowserFixture;
use App\Modules\Asisten\Enums\AnswerKind;
use App\Modules\Asisten\Models\AsistenQuestion;
use App\Platform\Settings\Contracts\SchoolSettings;

/**
 * TESTING ONLY: prepares and cleans up the staff pages of Tanya Asisten for one school (`--school`).
 *
 * - `action: prepare` returns the stored settings of Tanya Asisten, puts them back to the built-in values and logs a
 *   few made-up questions that end with `(contoh …)`; it can run again.
 * - `action: restore` puts back the settings given in `stored` and removes those questions.
 */
final readonly class AsistenAdmin implements BrowserFixture
{
    private const array KEYS = [
        'asisten.widget_enabled', 'asisten.greeting', 'asisten.quick_choices', 'asisten.picture',
        'asisten.visitor_daily_limit', 'asisten.retention_days', 'asisten.ai_enabled',
    ];

    private const string MARK = '(contoh %)';

    public function __construct(private SchoolSettings $settings) {}

    public function __invoke(array $data): array
    {
        AsistenQuestion::query()->where('question', 'like', '%'.self::MARK)->delete();
        $stored = [];
        $given = is_array($data['stored'] ?? null) ? $data['stored'] : [];

        foreach (self::KEYS as $key) {
            if ($this->settings->has($key)) {
                $stored[$key] = $this->settings->get($key);
                $this->settings->forget($key);
            }

            if (($data['action'] ?? null) === 'restore' && array_key_exists($key, $given)) {
                $this->settings->set($key, $given[$key]);
            }
        }

        if (($data['action'] ?? null) !== 'restore') {
            $this->log('Apakah ada asrama untuk murid dari luar kota? (contoh 1)', AnswerKind::None, 40);
            $this->log('Kapan pengumuman hasil tes? (contoh 2)', AnswerKind::Qna, 45);
            $this->log('Can my child register from abroad? (contoh 3)', AnswerKind::AiUnknown, 1, 'en');
            $this->log('كيف أسجل ابني؟ (contoh 4)', AnswerKind::Ai, 1, 'ar');
        }

        return ['stored' => (object) $stored];
    }

    private function log(string $question, AnswerKind $kind, int $times, string $locale = 'id'): void
    {
        for ($number = 0; $number < $times; $number++) {
            AsistenQuestion::query()->forceCreate([
                'question' => $question, 'question_key' => mb_strtolower($question), 'locale' => $locale,
                'answered_by' => $kind, 'created_at' => now()->subMinutes($number),
            ]);
        }
    }
}
