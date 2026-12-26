<?php

declare(strict_types=1);

namespace App\Modules\Asisten\Answers;

use App\Http\Frontend\Locales;
use App\Modules\Situs\Models\SiteQnaItem;
use App\Platform\Settings\Contracts\SchoolSettings;

/**
 * Finds the published Tanya Jawab entry that answers a typed question (D-110). Words are weighted by rarity (BM25
 * idf). Coverage = weight of the question's words found in an entry (question and topic full, answer half) divided by
 * the weight of all its words. The best entry wins at THRESHOLD or more with at least one word in its question or
 * topic; ties go to the entry with the fewest other words, then to the BM25 score. On English and Arabic pages the
 * Indonesian text counts too.
 *
 * @phpstan-type Document array{item: SiteQnaItem, strong: array<string, int>, weak: array<string, int>, own: array<string, true>, length: int}
 * @phpstan-type Ranked array{item: SiteQnaItem, coverage: float, precision: float, score: float, strong: bool}
 */
final readonly class QnaMatcher
{
    public const float THRESHOLD = 0.6;

    private const float K1 = 1.2;

    private const float B = 0.75;

    public function __construct(private SchoolSettings $settings) {}

    /**
     * @return array{item: SiteQnaItem, related: list<SiteQnaItem>}|null
     */
    public function match(string $question, int $relatedCount = 2): ?array
    {
        $ranked = $this->rank($question);

        if ($ranked === [] || $ranked[0]['coverage'] < self::THRESHOLD || ! $ranked[0]['strong']) {
            return null;
        }

        $related = array_filter(
            array_slice($ranked, 1),
            static fn (array $row): bool => $row['strong'] && $row['coverage'] >= self::THRESHOLD * 0.6,
        );

        return ['item' => $ranked[0]['item'], 'related' => array_column(array_slice($related, 0, $relatedCount), 'item')];
    }

    /**
     * @return list<Ranked>
     */
    public function rank(string $question): array
    {
        $terms = array_values(array_unique(TextNormaliser::words($question)));
        $documents = $terms === [] ? [] : $this->documents();

        if ($documents === []) {
            return [];
        }

        $count = count($documents);
        $average = max(1, array_sum(array_column($documents, 'length')) / $count);
        $idf = [];

        foreach ($terms as $term) {
            $found = count(array_filter($documents, static fn (array $d): bool => isset($d['strong'][$term]) || isset($d['weak'][$term])));
            $idf[$term] = log(1 + ($count - $found + 0.5) / ($found + 0.5));
        }

        $total = array_sum($idf);
        $ranked = [];

        foreach ($documents as $document) {
            $matched = 0.0;
            $score = 0.0;
            $strongHit = false;

            foreach ($terms as $term) {
                $strong = $document['strong'][$term] ?? 0;
                $weak = $document['weak'][$term] ?? 0;
                $frequency = $strong * 2 + $weak;

                if ($frequency === 0) {
                    continue;
                }

                $strongHit = $strongHit || $strong > 0;
                $matched += $idf[$term] * ($strong > 0 ? 1 : 0.5);
                $score += $idf[$term] * ($frequency * (self::K1 + 1)) / ($frequency + self::K1 * (1 - self::B + self::B * $document['length'] / $average));
            }

            if ($matched > 0) {
                $own = count($document['own']);
                $ranked[] = [
                    'item' => $document['item'],
                    'coverage' => $total > 0 ? round($matched / $total, 4) : 0.0,
                    'precision' => $own > 0 ? round(count(array_intersect_key($document['own'], array_flip($terms))) / $own, 4) : 0.0,
                    'score' => $score,
                    'strong' => $strongHit,
                ];
            }
        }

        usort($ranked, static fn (array $a, array $b): int => [$b['coverage'], $b['precision'], $b['score']] <=> [$a['coverage'], $a['precision'], $a['score']]);

        return $ranked;
    }

    /**
     * @return list<Document>
     */
    private function documents(): array
    {
        if ($this->settings->get('site.qna.enabled') !== true) {
            return [];
        }

        $foreign = Locales::current() !== Locales::DEFAULT;
        $documents = [];

        foreach (SiteQnaItem::query()->published()->get() as $item) {
            $text = static function (string $column) use ($item, $foreign): string {
                $source = $foreign ? $item->getAttribute($column) : null;

                return $item->translated($column).(is_string($source) ? ' '.$source : '');
            };
            $own = TextNormaliser::words($text('question'));
            $strong = array_count_values([...$own, ...TextNormaliser::words($text('topic'))]);
            $weak = array_count_values(TextNormaliser::words($text('answer')));
            $documents[] = ['item' => $item, 'strong' => $strong, 'weak' => $weak, 'own' => array_fill_keys($own, true), 'length' => array_sum($strong) * 2 + array_sum($weak)];
        }

        return $documents;
    }
}
