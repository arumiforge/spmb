<?php

declare(strict_types=1);

namespace App\Modules\Situs\Http\Controllers;

use App\Modules\Situs\Data\TanyaJawabItemData;
use App\Modules\Situs\Data\TanyaJawabPageData;
use App\Modules\Situs\Data\TanyaJawabTopicData;
use App\Modules\Situs\Models\SiteQnaItem;
use App\Modules\Situs\Support\Seo\JsonLd;
use App\Modules\Situs\Support\Seo\SitePages;
use App\Platform\Settings\Contracts\SchoolSettings;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Public page "Tanya jawab" (`situs.tanya-jawab`; D-072, D-235): the published site_qna_items grouped by topic in
 * page order, in the page language (Indonesian when not translated), with a FAQPage JSON-LD for search engines.
 * 404 while `site.qna.enabled` is off.
 */
final class TanyaJawabController
{
    public function __invoke(SchoolSettings $settings): Response
    {
        abort_unless($settings->get('site.qna.enabled') === true, 404);

        /** @var array<string, array{title: string, items: list<TanyaJawabItemData>}> $groups */
        $groups = [];
        $faq = [];

        foreach (SiteQnaItem::query()->published()->get() as $item) {
            $question = (string) $item->translated('question');
            $answer = (string) $item->translated('answer');
            $groups[$item->topic] ??= ['title' => (string) $item->translated('topic'), 'items' => []];
            $groups[$item->topic]['items'][] = new TanyaJawabItemData(
                id: $item->id,
                anchor: 'pertanyaan-'.$item->id,
                question: $question,
                answer: $answer,
            );
            $faq[] = ['question' => $question, 'answer' => $answer];
        }

        $topics = [];
        $anchors = [];

        foreach ($groups as $topic => $group) {
            $anchor = 'topik-'.(Str::slug($topic) ?: (string) (count($topics) + 1));
            $anchor = in_array($anchor, $anchors, true) ? $anchor.'-'.(count($topics) + 1) : $anchor;
            $anchors[] = $anchor;
            $topics[] = new TanyaJawabTopicData(anchor: $anchor, title: $group['title'], items: $group['items']);
        }

        return Inertia::render('Situs/TanyaJawab', [
            'qna' => new TanyaJawabPageData(
                topics: $topics,
                faqJsonLd: $faq === [] ? null : JsonLd::encode(JsonLd::faq($faq)),
                requirementsUrl: SitePages::localizedUrl('situs.persyaratan'),
                scheduleUrl: SitePages::localizedUrl('situs.jadwal'),
            ),
        ]);
    }
}
