import type { StatusScores, Text } from './types';

/** The announced test scores: values only, never staff notes, with a reminder that they do not decide alone. */
export function Scores({ scores, text }: { scores: StatusScores; text: Text }) {
    const sums = [
        { key: 'total', label: text('areas.announcements.total', 'Jumlah'), value: scores.total },
        { key: 'weighted', label: text('areas.announcements.weighted', 'Nilai akhir'), value: scores.weighted },
    ].filter((sum) => sum.value !== null);

    return (
        <section
            aria-labelledby="cek-status-scores-title"
            className="flex flex-col gap-3"
            data-testid="cek-status-scores"
        >
            <h3 id="cek-status-scores-title" className="font-semibold">
                {text('areas.announcements.scores', 'Nilai tes')}
            </h3>
            <div className="overflow-hidden rounded-lg border">
                <table className="w-full text-sm">
                    <thead className="bg-muted/50 text-muted-foreground">
                        <tr>
                            <th scope="col" className="px-3 py-2 text-start font-medium">
                                {text('areas.announcements.part', 'Bagian tes')}
                            </th>
                            <th scope="col" className="px-3 py-2 text-end font-medium">
                                {text('areas.announcements.value', 'Nilai')}
                            </th>
                        </tr>
                    </thead>
                    <tbody className="divide-y">
                        {scores.rows.map((row) => (
                            <tr key={row.name}>
                                <th scope="row" className="px-3 py-2 text-start font-normal break-words">
                                    <bdi>{row.name}</bdi>
                                </th>
                                <td className="px-3 py-2 text-end font-medium tabular-nums">
                                    <bdi>{row.value}</bdi>
                                </td>
                            </tr>
                        ))}
                    </tbody>
                    {sums.length > 0 && (
                        <tfoot className="divide-y border-t bg-muted/30 font-semibold">
                            {sums.map((sum) => (
                                <tr key={sum.key}>
                                    <th scope="row" className="px-3 py-2 text-start">
                                        {sum.label}
                                    </th>
                                    <td
                                        className="px-3 py-2 text-end tabular-nums"
                                        data-testid={`cek-status-scores-${sum.key}`}
                                    >
                                        <bdi>{sum.value}</bdi>
                                    </td>
                                </tr>
                            ))}
                        </tfoot>
                    )}
                </table>
            </div>
            <p className="text-sm text-muted-foreground">
                {text('areas.announcements.scoresNote', 'Nilai tes bukan satu-satunya penentu hasil seleksi.')}
            </p>
        </section>
    );
}
