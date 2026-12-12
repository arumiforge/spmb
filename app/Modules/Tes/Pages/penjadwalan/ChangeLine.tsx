import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

/** "from → to" of a schedule change: the old session struck through, the new one after an arrow. */
export function ChangeLine({ from, to }: { from: string | null; to: string | null }) {
    const t = useT();

    return (
        <div className="flex min-w-56 flex-col gap-0.5 whitespace-normal">
            {from && (
                <span className={to ? 'text-muted-foreground line-through' : undefined}>
                    <span className="sr-only">{t('TesPenjadwalan.from')}: </span>
                    {from}
                </span>
            )}
            {to && (
                <span className="flex items-start gap-1">
                    {from && (
                        <Icon
                            name="arrow-right-01-round"
                            className="mt-0.5 size-4 shrink-0 text-muted-foreground rtl:rotate-180"
                        />
                    )}
                    <span>
                        <span className="sr-only">{t('TesPenjadwalan.to')}: </span>
                        {to}
                    </span>
                </span>
            )}
        </div>
    );
}
