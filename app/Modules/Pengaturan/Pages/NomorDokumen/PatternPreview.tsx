import { useEffect, useState } from 'react';
import { useFormContext, useWatch } from 'react-hook-form';

import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';

import { previewPattern } from './pattern';
import type { NumberExample, PatternCheck } from './types';

/** Waiting time after the last key press before the server is asked (ms). */
const DELAY = 400;

type Check = { state: 'checking' } | { state: 'failed' } | ({ state: 'done'; format: string } & PatternCheck);

/**
 * The example number for the pattern being typed: worked out in the browser on every key press, then confirmed by
 * the server (NumberPattern::validate), whose friendly problems are listed under it.
 */
export function PatternPreview({ example, previewUrl }: { example: NumberExample; previewUrl: string }) {
    const t = useT();
    const { control } = useFormContext();
    const watched = useWatch({ control, name: 'format' });
    const format = typeof watched === 'string' ? watched.trim() : '';
    const [check, setCheck] = useState<Check>({ state: 'checking' });

    useEffect(() => {
        const controller = new AbortController();
        const timer = window.setTimeout(() => {
            setCheck({ state: 'checking' });
            fetch(`${previewUrl}?${new URLSearchParams({ format }).toString()}`, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
                signal: controller.signal,
            })
                .then(async (response) => {
                    if (!response.ok) {
                        throw new Error(String(response.status));
                    }

                    const body = (await response.json()) as PatternCheck;
                    setCheck({ state: 'done', format, ...body });
                })
                .catch(() => {
                    if (!controller.signal.aborted) {
                        setCheck({ state: 'failed' });
                    }
                });
        }, DELAY);

        return () => {
            window.clearTimeout(timer);
            controller.abort();
        };
    }, [format, previewUrl]);

    const current = check.state === 'done' && check.format === format ? check : null;
    const shown = format === '' ? '' : previewPattern(format, example);
    const problems = current?.problems ?? [];
    const help = t(
        example.yearName ? 'PengaturanNomorDokumen.number.previewHelp' : 'PengaturanNomorDokumen.number.previewNoYear',
        { year: example.yearName ?? example.year, wave: example.wave, class: example.class },
    );

    return (
        <section
            aria-labelledby="contoh-nomor"
            className={cn(
                'flex flex-col gap-2 rounded-lg border p-4',
                problems.length > 0 ? 'border-destructive/40 bg-destructive/5' : 'bg-muted/40',
            )}
        >
            <h3 id="contoh-nomor" className="text-sm font-medium">
                {t('PengaturanNomorDokumen.number.preview')}
            </h3>
            <p
                dir="ltr"
                className="min-h-8 font-mono text-xl font-semibold break-all text-foreground sm:text-2xl"
                data-testid="contoh-nomor"
            >
                {shown || '—'}
            </p>
            <p className="text-sm text-muted-foreground">{help}</p>
            <div aria-live="polite" className="text-sm">
                {current === null && check.state !== 'failed' ? (
                    <p className="flex items-center gap-2 text-muted-foreground">
                        <Icon name="loading" className="size-4 animate-spin motion-reduce:animate-none" />
                        {t('PengaturanNomorDokumen.number.checking')}
                    </p>
                ) : null}
                {check.state === 'failed' ? (
                    <p className="flex items-center gap-2 text-muted-foreground">
                        <Icon name="information-circle" className="size-4" />
                        {t('PengaturanNomorDokumen.number.checkFailed')}
                    </p>
                ) : null}
                {current?.valid ? (
                    <p className="flex items-center gap-2 text-emerald-700 dark:text-emerald-300">
                        <Icon name="checkmark-circle-02" className="size-4" />
                        {t('PengaturanNomorDokumen.number.checked')}
                    </p>
                ) : null}
                {problems.length > 0 ? (
                    <ul className="flex flex-col gap-1 text-destructive">
                        {problems.map((problem) => (
                            <li key={problem} className="flex items-start gap-2">
                                <Icon name="alert-circle" className="mt-0.5 size-4 shrink-0" />
                                <span>{problem}</span>
                            </li>
                        ))}
                    </ul>
                ) : null}
            </div>
        </section>
    );
}
