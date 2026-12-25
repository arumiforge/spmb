import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import { cn } from '@/lib/utils';

import type { StatusResult, Text } from './types';

/**
 * The announced selection result (D-124): congratulations when placed, a calm and kind message otherwise (never a red
 * refusal), then the class, the committee's note, the school's next steps and the public announcement. The server
 * sends it only while that announcement is visible.
 */
export function Result({ result, text }: { result: StatusResult; text: Text }) {
    return (
        <section
            aria-labelledby="cek-status-result-title"
            className="flex flex-col gap-4"
            data-testid="cek-status-result"
        >
            <div
                className={cn(
                    'flex items-start gap-3 rounded-xl border p-4 sm:gap-4 sm:p-5',
                    result.placed ? 'border-primary/30 bg-primary/10' : 'bg-muted/50',
                )}
                data-placed={result.placed}
            >
                <Icon
                    name={result.placed ? 'checkmark-badge-01' : 'information-circle'}
                    className={cn('mt-0.5 size-8 shrink-0', result.placed ? 'text-primary' : 'text-muted-foreground')}
                />
                <div className="flex min-w-0 flex-col gap-1">
                    <h3 id="cek-status-result-title" className="text-sm font-medium text-muted-foreground">
                        {text('areas.announcements.result', 'Hasil seleksi')}
                    </h3>
                    <p dir="auto" className="text-2xl font-bold break-words" data-testid="cek-status-result-label">
                        {result.label}
                    </p>
                    <p>
                        {result.placed
                            ? text('areas.announcements.placed', 'Selamat! Kami senang menyambut Anda.')
                            : text(
                                  'areas.announcements.notPlaced',
                                  'Terima kasih sudah mengikuti seleksi. Setiap usaha Anda berharga.',
                              )}
                    </p>
                    {result.className && (
                        <p className="mt-1">
                            <span className="text-muted-foreground">
                                {text('areas.announcements.class', 'Diterima di kelas')}:
                            </span>{' '}
                            <bdi className="font-semibold" data-testid="cek-status-result-class">
                                {result.className}
                            </bdi>
                        </p>
                    )}
                </div>
            </div>
            {result.note && (
                <Note
                    title={text('areas.announcements.note', 'Catatan dari panitia')}
                    body={result.note}
                    testId="cek-status-result-note"
                />
            )}
            {result.nextNote && (
                <Note
                    title={text('areas.announcements.next', 'Langkah berikutnya')}
                    body={result.nextNote}
                    testId="cek-status-result-next"
                />
            )}
            <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <p className="min-w-0 text-sm break-words text-muted-foreground">
                    <bdi>{result.announcement.title}</bdi>
                    <br />
                    {text('areas.announcements.announcedOn', 'Diumumkan')} <bdi>{result.announcement.publishedOn}</bdi>
                </p>
                <Button asChild variant="outline" className="shrink-0 self-start sm:self-auto">
                    <a href={result.announcement.url} data-testid="cek-status-result-announcement">
                        <Icon name="megaphone-01" />
                        {text('areas.announcements.read', 'Baca pengumuman')}
                    </a>
                </Button>
            </div>
        </section>
    );
}

function Note({ title, body, testId }: { title: string; body: string; testId: string }) {
    return (
        <div className="flex flex-col gap-1 rounded-md border-s-4 border-primary/40 bg-muted/50 p-3">
            <h4 className="text-sm font-semibold">{title}</h4>
            <p dir="auto" className="break-words whitespace-pre-line" data-testid={testId}>
                {body}
            </p>
        </div>
    );
}
