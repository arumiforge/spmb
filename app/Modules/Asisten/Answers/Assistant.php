<?php

declare(strict_types=1);

namespace App\Modules\Asisten\Answers;

use App\Central\Ai\AiGateway;
use App\Central\Ai\AiReply;
use App\Http\Frontend\Locales;
use App\Modules\Asisten\Enums\AnswerKind;
use App\Modules\Asisten\Models\AsistenQuestion;
use App\Modules\Asisten\Support\QuickChoices;
use App\Modules\Asisten\Support\UsageLimiter;
use App\Modules\Pengaturan\Support\SchoolTime;
use App\Modules\Situs\Models\SiteQnaItem;
use App\Modules\Situs\Support\Seo\SitePages;
use App\Platform\Settings\Contracts\SchoolSettings;
use Illuminate\Support\Facades\Date;

/**
 * Answers one question of a visitor (D-110): the Tanya Jawab search first, the AI only when nothing matches (or the
 * visitor asks for it), then the committee. Personal data is masked before anything else happens with the text.
 *
 * @phpstan-import-type Choice from QuickChoices
 */
final readonly class Assistant
{
    public function __construct(
        private QnaMatcher $matcher,
        private AiGateway $gateway,
        private UsageLimiter $limiter,
        private Knowledge $knowledge,
        private SchoolSettings $settings,
        private SchoolTime $time,
    ) {}

    public function aiAvailable(): bool
    {
        return $this->settings->get('asisten.ai_enabled') === true && $this->gateway->available();
    }

    public function today(): string
    {
        return Date::now($this->time->zone())->toDateString();
    }

    public function ask(string $question, string $visitor, ?string $chat = null, bool $skipSearch = false): Answer
    {
        [$question, $masked] = TextNormaliser::maskPersonalData($question);
        $aiAvailable = $this->aiAvailable();
        $match = $skipSearch && $aiAvailable ? null : $this->matcher->match($question);

        if ($match !== null) {
            $item = $match['item'];
            $this->log($question, AnswerKind::Qna, qna: $item);

            return new Answer(
                AnswerKind::Qna,
                $item->translated('answer') ?? '',
                source: self::link($item),
                related: array_map(self::link(...), $match['related']),
                canAskAi: $aiAvailable,
                masked: $masked,
            );
        }

        if (! $aiAvailable) {
            return $this->fallback($question, AnswerKind::None, 'none', $masked);
        }

        $today = $this->today();
        $refused = $this->limiter->reserve($visitor, $today);

        if ($refused !== null) {
            return $this->fallback($question, AnswerKind::Limit, $refused === UsageLimiter::BY_VISITOR ? 'limitVisitor' : 'limitSchool', $masked);
        }

        $conversation = Conversation::open($chat);
        $reply = $this->gateway->ask($this->knowledge->systemPrompt(), [...$conversation->messages, ['role' => 'user', 'content' => $question]]);

        if (! $reply instanceof AiReply) {
            $this->limiter->refund($visitor, $today);

            return $this->fallback($question, AnswerKind::Error, 'error', $masked);
        }

        $unknown = str_contains($reply->text, Knowledge::UNKNOWN);
        $text = self::clean($reply->text);

        if ($text === '') {
            $unknown = true;
            $text = self::message('none');
        }

        $conversation->remember($question, $text);
        $kind = $unknown ? AnswerKind::AiUnknown : AnswerKind::Ai;
        $this->log($question, $kind, reply: $reply);

        return new Answer($kind, $text, showWhatsapp: $unknown, masked: $masked, conversation: $conversation->id);
    }

    /**
     * Counts a tap on a quick choice.
     *
     * @param  Choice  $choice
     */
    public function choose(array $choice): Answer
    {
        $this->log(QuickChoices::text($choice['label']), AnswerKind::Choice, choice: $choice['id']);

        return new Answer(AnswerKind::Choice, QuickChoices::text($choice['answer']), showWhatsapp: $choice['answer'] !== null);
    }

    /** Removes the marker, pictures and every link that leaves this website (its text stays). */
    public static function clean(string $text): string
    {
        $text = str_replace(Knowledge::UNKNOWN, '', $text);
        $text = (string) preg_replace('/!\[([^\]]*)\]\([^)]*\)/u', '$1', $text);
        $text = (string) preg_replace('/\[([^\]]*)\]\((?!\/(?![\/\\\\]))[^)]*\)/u', '$1', $text);

        return trim((string) preg_replace('/<[^>]*>/u', '', $text));
    }

    private function fallback(string $question, AnswerKind $kind, string $message, bool $masked): Answer
    {
        $this->log($question, $kind);

        return new Answer($kind, self::message($message), showWhatsapp: true, masked: $masked);
    }

    private static function message(string $key): string
    {
        $text = __('Asisten.answers.'.$key);

        return is_string($text) ? $text : '';
    }

    /**
     * @return array{title: string, url: string|null}
     */
    private static function link(SiteQnaItem $item): array
    {
        $page = SitePages::localizedUrl('situs.tanya-jawab');

        return ['title' => $item->translated('question') ?? '', 'url' => $page === null ? null : $page.'#pertanyaan-'.$item->id];
    }

    private function log(string $question, AnswerKind $kind, ?SiteQnaItem $qna = null, ?AiReply $reply = null, ?string $choice = null): void
    {
        AsistenQuestion::query()->create([
            'question' => $question,
            'question_key' => mb_substr(TextNormaliser::key($question), 0, 191),
            'locale' => Locales::current(),
            'answered_by' => $kind,
            'site_qna_item_id' => $qna?->id,
            'choice_id' => $choice,
            'connection_name' => $reply?->connection,
            'tokens_in' => $reply?->tokensIn,
            'tokens_out' => $reply?->tokensOut,
        ]);
    }
}
