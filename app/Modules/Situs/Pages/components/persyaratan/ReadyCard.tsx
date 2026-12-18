import { Link } from '@inertiajs/react';

import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

/** Closing call to action: register (when the form is open) and the schedule or questions pages (when shown). */
export function ReadyCard({
    register,
    links,
}: {
    register: { label: string; url: string } | null;
    links: { schedule: string | null; qna: string | null };
}) {
    const t = useT();

    if (!register && !links.schedule && !links.qna) {
        return null;
    }

    return (
        <section
            aria-labelledby="siap-title"
            className="rounded-2xl border bg-primary/5 px-5 py-8 text-center sm:px-10"
        >
            <h2 id="siap-title" className="text-xl font-semibold sm:text-2xl">
                {t('SitusPersyaratan.actions.title')}
            </h2>
            {/* The muted grey falls under 4.5:1 on the brand tint, so a softened foreground instead. */}
            <p className="mt-2 text-foreground/75">{t('SitusPersyaratan.actions.text')}</p>
            <div className="mt-6 flex flex-col items-stretch justify-center gap-3 sm:flex-row sm:items-center">
                {register && (
                    <Button asChild size="lg">
                        <Link href={register.url}>
                            <Icon name="user-add-01" />
                            {register.label}
                        </Link>
                    </Button>
                )}
                {links.schedule && (
                    <Button asChild size="lg" variant="outline">
                        <Link href={links.schedule}>
                            <Icon name="calendar-03" />
                            {t('SitusPersyaratan.actions.schedule')}
                        </Link>
                    </Button>
                )}
                {links.qna && (
                    <Button asChild size="lg" variant="ghost">
                        <Link href={links.qna}>
                            <Icon name="message-question" />
                            {t('SitusPersyaratan.actions.qna')}
                        </Link>
                    </Button>
                )}
            </div>
        </section>
    );
}
