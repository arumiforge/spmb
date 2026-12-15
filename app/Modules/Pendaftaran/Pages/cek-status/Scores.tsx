import { useT } from '@/lib/i18n';

import type { PublishedScores } from './types';

/** The announced test scores on the status page: values only, never staff notes. */
export function Scores({ scores }: { scores: PublishedScores }) {
    const t = useT();

    return (
        <div className="flex flex-col gap-3" data-testid="cek-status-scores">
            <h3 className="text-base font-semibold">{t('CekStatus.scoresTitle')}</h3>
            <div className="overflow-x-auto rounded-lg border">
                <table className="w-full text-sm">
                    <thead className="bg-muted/50 text-muted-foreground">
                        <tr>
                            <th scope="col" className="px-3 py-2 text-start font-medium">
                                {t('CekStatus.scoresPart')}
                            </th>
                            <th scope="col" className="px-3 py-2 text-end font-medium">
                                {t('CekStatus.scoresValue')}
                            </th>
                        </tr>
                    </thead>
                    <tbody className="divide-y">
                        {scores.components.map((component) => (
                            <tr key={component.name}>
                                <td className="px-3 py-2">
                                    <bdi>{component.name}</bdi>
                                </td>
                                <td className="px-3 py-2 text-end font-medium tabular-nums">
                                    <bdi>{component.value}</bdi>
                                </td>
                            </tr>
                        ))}
                    </tbody>
                    {(scores.total !== null || scores.weightedTotal !== null) && (
                        <tfoot className="border-t font-semibold">
                            {scores.total !== null && (
                                <tr>
                                    <th scope="row" className="px-3 py-2 text-start">
                                        {t('CekStatus.scoresTotal')}
                                    </th>
                                    <td className="px-3 py-2 text-end tabular-nums" data-field="total">
                                        <bdi>{scores.total}</bdi>
                                    </td>
                                </tr>
                            )}
                            {scores.weightedTotal !== null && (
                                <tr>
                                    <th scope="row" className="px-3 py-2 text-start">
                                        {t('CekStatus.scoresWeighted')}
                                    </th>
                                    <td className="px-3 py-2 text-end tabular-nums" data-field="weighted">
                                        <bdi>{scores.weightedTotal}</bdi>
                                    </td>
                                </tr>
                            )}
                        </tfoot>
                    )}
                </table>
            </div>
            <p className="text-sm text-muted-foreground">
                {t('CekStatus.scoresPublished', [scores.publishedAt])} {t('CekStatus.scoresNote')}
            </p>
        </div>
    );
}
