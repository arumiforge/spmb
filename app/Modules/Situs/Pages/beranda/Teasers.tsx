import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

import { DocumentCard } from '../situs/DocumentCard';
import { documentTeaser } from '../situs/logic';
import type { QuestionTopic, RequirementDocument, WaveCard as Wave } from '../situs/types';
import { WaveCard } from '../situs/WaveCard';
import { MoreLink, Section } from './Section';

/** Waves of the current year in time order (D-121), compact, with a link to the full schedule. */
export function WaveTimeline({
    waves,
    schedule,
    muted = false,
}: {
    waves: Wave[];
    schedule: string | null;
    muted?: boolean;
}) {
    const t = useT();

    return (
        <Section
            id="gelombang"
            title={t('SitusPublik.home.wavesTitle')}
            intro={t('SitusPublik.home.wavesIntro')}
            muted={muted}
            testId="wave-timeline"
        >
            <ol className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                {waves.map((wave) => (
                    <li key={wave.id}>
                        <WaveCard wave={wave} />
                    </li>
                ))}
            </ol>
            {schedule && (
                <MoreLink href={schedule} testId="waves-all">
                    {t('SitusPublik.home.wavesAll')}
                </MoreLink>
            )}
        </Section>
    );
}

/** Up to six documents (uploads first), "+N berkas lainnya" and a link to /persyaratan. */
export function RequirementsTeaser({
    documents,
    requirements,
    muted = false,
}: {
    documents: RequirementDocument[];
    requirements: string | null;
    muted?: boolean;
}) {
    const t = useT();
    const { shown, more } = documentTeaser(documents);

    return (
        <Section
            id="persyaratan"
            title={t('SitusPublik.home.requirementsTitle')}
            intro={t('SitusPublik.home.requirementsIntro')}
            muted={muted}
            testId="requirements-teaser"
        >
            <ul className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                {shown.map((doc) => (
                    <li key={doc.id}>
                        <DocumentCard doc={doc} compact />
                    </li>
                ))}
            </ul>
            {(more > 0 || requirements) && (
                <div className="flex flex-wrap items-center gap-x-6 gap-y-2">
                    {more > 0 && (
                        <p className="text-sm text-muted-foreground" data-testid="requirements-more">
                            {t('SitusPublik.home.requirementsMore', [more])}
                        </p>
                    )}
                    {requirements && (
                        <MoreLink href={requirements} testId="requirements-all">
                            {t('SitusPublik.home.requirementsAll')}
                        </MoreLink>
                    )}
                </div>
            )}
        </Section>
    );
}

/** At most four questions as native disclosures (they open without JavaScript); answers are safe HTML. */
export function FaqTeaser({
    questions,
    qa,
    muted = false,
}: {
    questions: QuestionTopic[];
    qa: string | null;
    muted?: boolean;
}) {
    const t = useT();
    const items = questions.flatMap((topic) => topic.items);

    return (
        <Section
            id="tanya-jawab"
            title={t('SitusPublik.home.faqTitle')}
            intro={t('SitusPublik.home.faqIntro')}
            muted={muted}
            testId="faq-teaser"
        >
            <div className="flex max-w-3xl flex-col gap-3">
                {items.map((item) => (
                    <details
                        key={item.id}
                        id={item.id}
                        className="group rounded-xl border bg-card text-card-foreground shadow-xs"
                    >
                        <summary className="flex cursor-pointer list-none items-start justify-between gap-4 rounded-xl px-5 py-4 font-semibold focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none [&::-webkit-details-marker]:hidden">
                            <h3 className="leading-snug">
                                <bdi>{item.question}</bdi>
                            </h3>
                            <Icon
                                name="arrow-down-01-round"
                                className="mt-0.5 size-5 text-muted-foreground transition-transform group-open:rotate-180 motion-reduce:transition-none"
                            />
                        </summary>
                        <div
                            dir="auto"
                            className="space-y-3 px-5 pb-5 text-sm leading-relaxed text-muted-foreground [&_a]:text-primary [&_a]:underline [&_ol]:list-decimal [&_ol]:ps-6 [&_strong]:text-foreground [&_ul]:list-disc [&_ul]:ps-6"
                            dangerouslySetInnerHTML={{ __html: item.html }}
                        />
                    </details>
                ))}
            </div>
            {qa && (
                <MoreLink href={qa} testId="faq-all">
                    {t('SitusPublik.home.faqAll')}
                </MoreLink>
            )}
        </Section>
    );
}
