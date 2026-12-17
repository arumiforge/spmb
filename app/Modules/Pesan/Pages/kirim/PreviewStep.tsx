import { Notice } from '@/components/admin/Notice';
import { useT } from '@/lib/i18n';

import type { Preview } from './types';

/** Step 3: how many children, how many get a message, how many are skipped, and one message as it will read. */
export function PreviewStep({ preview }: { preview: Preview }) {
    const t = useT();

    const counts: [string, number, string][] = [
        [t('Pesan.previewTotal'), preview.total, ''],
        [t('Pesan.previewValid'), preview.valid, 'text-emerald-700 dark:text-emerald-300'],
        [t('Pesan.previewSkipped'), preview.skipped, preview.skipped > 0 ? 'text-amber-700 dark:text-amber-300' : ''],
    ];

    return (
        <div className="flex flex-col gap-4">
            <dl className="grid gap-3 sm:grid-cols-3" data-slot="preview-counts">
                {counts.map(([label, value, tone]) => (
                    <div key={label} className="flex flex-col gap-1 rounded-md border p-3">
                        <dt className="text-sm text-muted-foreground">{label}</dt>
                        <dd className={`text-2xl font-semibold tabular-nums ${tone}`}>{value}</dd>
                    </div>
                ))}
            </dl>

            {preview.total === 0 && <Notice tone="warning">{t('Pesan.previewEmpty')}</Notice>}
            {preview.total > 0 && preview.valid === 0 && <Notice tone="warning">{t('Pesan.previewNoValid')}</Notice>}

            {preview.example && (
                <section className="flex flex-col gap-2" aria-labelledby="contoh-pesan">
                    <p className="text-sm text-muted-foreground">{t('Pesan.previewIntro')}</p>
                    <h3 id="contoh-pesan" className="text-sm font-medium">
                        {t('Pesan.previewFor', [preview.example.name, preview.example.number])}
                    </h3>
                    <p className="text-xs text-muted-foreground">
                        {preview.example.phone
                            ? t('Pesan.previewTo', [preview.example.phone])
                            : t('Pesan.previewNoNumber')}
                    </p>
                    <div
                        className="max-w-xl rounded-lg rounded-tl-none border bg-emerald-50 p-3 text-sm break-words whitespace-pre-wrap text-emerald-950 dark:bg-emerald-950/40 dark:text-emerald-50"
                        data-slot="example-body"
                    >
                        {preview.example.body}
                    </div>
                </section>
            )}
        </div>
    );
}
