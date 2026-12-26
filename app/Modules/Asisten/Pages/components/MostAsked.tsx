import { useState } from 'react';

import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';
import { formatNumber, useDocumentLanguage } from '@/lib/locale';
import { tambah } from '@/routes/situs-admin/tanya-jawab';
import { ListCard } from '@modules/Pengaturan/Pages/Pendaftaran/ListCard';

import type { AskedQuestion, QuestionLogProps } from './admin-types';
import { ViewLinks } from './ViewLinks';

/** Typed questions, the most asked first; with the permission for the website also the way into Tanya Jawab. */
export function MostAsked({
    rows,
    top,
    mayAdd,
}: {
    rows: AskedQuestion[];
    top: QuestionLogProps['top'];
    mayAdd: boolean;
}) {
    const t = useT();
    const { locale } = useDocumentLanguage();
    const [copied, setCopied] = useState<string | null>(null);

    const copy = async (row: AskedQuestion) => {
        try {
            await navigator.clipboard.writeText(row.question);
            setCopied(row.key);
        } catch {
            setCopied(null);
        }
    };

    return (
        <ListCard
            id="paling-sering"
            icon="chart-increase"
            title={<h2>{t('AsistenAdmin.log.top.title')}</h2>}
            intro={mayAdd ? `${t('AsistenAdmin.log.top.intro')} ${t('AsistenAdmin.log.top.addHint')}` : undefined}
        >
            <div className="flex flex-col gap-4">
                <ViewLinks
                    label={t('AsistenAdmin.log.top.choose')}
                    name="sering"
                    value={top}
                    options={(['belum', 'semua'] as const).map((value) => ({
                        value,
                        label: t(`AsistenAdmin.log.top.${value}`),
                    }))}
                />
                {rows.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        {t(top === 'belum' ? 'AsistenAdmin.log.top.noneOpen' : 'AsistenAdmin.log.top.none')}
                    </p>
                ) : (
                    <ol className="divide-y rounded-lg border" data-testid="paling-sering-daftar">
                        {rows.map((row) => (
                            <li key={row.key} className="flex flex-col gap-3 p-3 md:flex-row md:items-center">
                                <div className="flex min-w-0 flex-1 flex-col gap-1">
                                    <span className="font-medium break-words" dir="auto">
                                        {row.question}
                                    </span>
                                    <span className="flex flex-wrap items-center gap-2 text-sm text-muted-foreground">
                                        {t('AsistenAdmin.log.top.times', [formatNumber(row.count, locale)])}
                                        <Badge variant="outline">{t(`AsistenAdmin.log.kinds.${row.kind}`)}</Badge>
                                    </span>
                                </div>
                                {mayAdd && row.kind !== 'qna' && (
                                    <div className="flex flex-wrap gap-2">
                                        <Button
                                            type="button"
                                            variant="outline"
                                            className="h-11 md:h-8"
                                            onClick={() => void copy(row)}
                                        >
                                            <Icon name={copied === row.key ? 'tick-02' : 'copy-01'} aria-hidden />
                                            {t(
                                                copied === row.key
                                                    ? 'AsistenAdmin.log.top.copied'
                                                    : 'AsistenAdmin.log.top.copy',
                                            )}
                                        </Button>
                                        <Button asChild variant="outline" className="h-11 md:h-8">
                                            <a href={tambah.url()} target="_blank" rel="noopener">
                                                <Icon name="add-01" aria-hidden />
                                                {t('AsistenAdmin.log.top.add')}
                                            </a>
                                        </Button>
                                    </div>
                                )}
                            </li>
                        ))}
                    </ol>
                )}
            </div>
        </ListCard>
    );
}
