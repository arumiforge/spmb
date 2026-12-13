import { Link } from '@inertiajs/react';
import { useRef, useState, type FormEvent } from 'react';

import { StatusBadge, useConfirm } from '@/components/spmb';
import { QrScanner } from '@/components/spmb/QrScanner';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

import { isWaiting } from './roster';
import type { ScanResult } from './types';

/** Whether the device has a mouse or trackpad (keep the field focused for USB scanners, but never open
 *  the on-screen keyboard on phones by focusing it). */
const finePointer = () => typeof window !== 'undefined' && window.matchMedia?.('(pointer: fine)').matches === true;

export interface ScanPanelProps {
    scan: ScanResult | null;
    sessionFull: boolean;
    busy: boolean;
    /** Sends a scanned or typed code; `done` runs when the visit ends. */
    onLookup: (code: string, done: () => void) => void;
    onRecordPresent: (registrationId: number, done: () => void) => void;
    onMoveHere: (registrationId: number, overQuota: boolean, done: () => void) => void;
}

/** Who was scanned, and the one big button for what comes next. */
function ScanResultCard({
    scan,
    busy,
    onClose,
    onRecordPresent,
    onMoveHere,
}: {
    scan: ScanResult;
    busy: boolean;
    onClose: () => void;
    onRecordPresent: () => void;
    onMoveHere: () => void;
}) {
    const t = useT();
    const { applicant } = scan;
    const details = [
        applicant.number,
        applicant.className,
        applicant.seat !== null ? t('TesKehadiran.seat', [applicant.seat]) : '',
    ].filter(Boolean);
    const elsewhere = scan.state !== 'here';

    return (
        <div
            role="region"
            aria-label={applicant.name}
            className={
                elsewhere
                    ? 'flex flex-col gap-3 rounded-lg border border-amber-300 bg-amber-50 p-4 dark:border-amber-800 dark:bg-amber-950'
                    : 'flex flex-col gap-3 rounded-lg border bg-muted/40 p-4'
            }
        >
            <div className="flex items-start justify-between gap-2">
                {applicant.photo && (
                    <img
                        src={applicant.photo}
                        alt={t('TesKehadiran.photoAlt', [applicant.name])}
                        className="h-24 w-18 shrink-0 rounded-md border object-cover"
                    />
                )}
                <div className="min-w-0 flex-1">
                    <p className="text-lg leading-tight font-semibold break-words">{applicant.name}</p>
                    <p className="text-sm text-muted-foreground">{details.join(' · ')}</p>
                </div>
                <Button
                    type="button"
                    variant="ghost"
                    size="icon"
                    onClick={onClose}
                    aria-label={t('TesKehadiran.close')}
                >
                    <Icon name="cancel-01" />
                </Button>
            </div>

            {scan.state === 'here' && applicant.status && (
                <>
                    <div className="flex flex-wrap items-center gap-2">
                        <StatusBadge group="test" status={applicant.status} />
                        {applicant.status === 'present' && applicant.attendedAt && (
                            <span className="text-sm">{t('TesKehadiran.scanAlready', [applicant.attendedAt])}</span>
                        )}
                        {applicant.status === 'finished' && (
                            <span className="text-sm">{t('TesKehadiran.scanDone')}</span>
                        )}
                    </div>
                    {(isWaiting(applicant.status) || applicant.status === 'absent') && (
                        <Button
                            type="button"
                            size="lg"
                            className="h-14 w-full text-base"
                            disabled={busy}
                            onClick={onRecordPresent}
                        >
                            <Icon name="user-check-01" className="size-5" />
                            {t('TesKehadiran.recordPresent')}
                        </Button>
                    )}
                </>
            )}

            {elsewhere && (
                <>
                    <p className="flex items-start gap-2 text-sm">
                        <Icon name="alert-02" className="mt-0.5 text-amber-700 dark:text-amber-300" />
                        <span>
                            {scan.message}
                            {scan.other && (
                                <>
                                    <br />
                                    {scan.other.label}
                                </>
                            )}
                        </span>
                    </p>
                    <div className="flex flex-col gap-2">
                        <Button
                            type="button"
                            size="lg"
                            className="h-12 w-full whitespace-normal"
                            disabled={busy}
                            onClick={onMoveHere}
                        >
                            <Icon name="user-arrow-left-right" />
                            {t(scan.state === 'elsewhere' ? 'TesKehadiran.moveHere' : 'TesKehadiran.assignHere')}
                        </Button>
                        {scan.other && (
                            <Button asChild variant="outline" size="lg" className="h-11 w-full">
                                <Link href={scan.other.url}>{t('TesKehadiran.openOther')}</Link>
                            </Button>
                        )}
                    </div>
                </>
            )}
        </div>
    );
}

/**
 * The scanner on top of the session page: the camera, a field for typed numbers and USB scanners (kept focused
 * on computers), and the scanned participant with one large button to record "Hadir".
 */
export function ScanPanel({ scan, sessionFull, busy, onLookup, onRecordPresent, onMoveHere }: ScanPanelProps) {
    const t = useT();
    const input = useRef<HTMLInputElement>(null);
    const [code, setCode] = useState('');
    const [error, setError] = useState<string | null>(null);
    // Every visit brings a new scan object (or none), so closing hides only the one on screen.
    const [dismissed, setDismissed] = useState<ScanResult | null>(null);
    const shown = scan !== null && scan !== dismissed ? scan : null;
    const { confirm, dialog } = useConfirm();

    const refocus = () => {
        if (finePointer()) input.current?.focus();
    };

    const lookup = (value: string) => {
        const trimmed = value.trim();
        if (trimmed === '') {
            setError(t('TesKehadiran.codeRequired'));
            input.current?.focus();
            return;
        }
        setError(null);
        onLookup(trimmed, () => {
            setCode('');
            refocus();
        });
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();
        lookup(code);
    };

    const moveHere = async (result: ScanResult) => {
        const ok = await confirm({
            title: t('TesKehadiran.moveTitle'),
            description: t(sessionFull ? 'TesKehadiran.moveConfirmFull' : 'TesKehadiran.moveConfirm', [
                result.applicant.name,
            ]),
            confirmLabel: t(result.state === 'elsewhere' ? 'TesKehadiran.moveHere' : 'TesKehadiran.assignHere'),
        });
        if (ok) onMoveHere(result.applicant.id, sessionFull, refocus);
    };

    return (
        <Card className="gap-4">
            <CardHeader>
                <CardTitle>
                    <h2 className="flex items-center gap-2">
                        <Icon name="qr-code" />
                        {t('TesKehadiran.scanTitle')}
                    </h2>
                </CardTitle>
                <CardDescription>{t('TesKehadiran.scanIntro')}</CardDescription>
            </CardHeader>
            <CardContent className="flex flex-col gap-4">
                <QrScanner
                    paused={busy}
                    onResult={lookup}
                    text={{
                        start: t('TesKehadiran.cameraStart'),
                        stop: t('TesKehadiran.cameraStop'),
                        starting: t('TesKehadiran.cameraStarting'),
                        unavailable: t('TesKehadiran.cameraNone'),
                        denied: t('TesKehadiran.cameraDenied'),
                        video: t('TesKehadiran.cameraVideo'),
                    }}
                />
                <form onSubmit={submit} className="flex flex-col gap-2" noValidate>
                    <Label htmlFor="kode-kartu">{t('TesKehadiran.codeLabel')}</Label>
                    <div className="flex gap-2">
                        <Input
                            ref={input}
                            id="kode-kartu"
                            name="kode"
                            value={code}
                            onChange={(event) => setCode(event.target.value)}
                            autoComplete="off"
                            autoCapitalize="characters"
                            enterKeyHint="search"
                            maxLength={300}
                            // USB scanners type into the focused field; on phones the keyboard stays closed.
                            autoFocus={finePointer()}
                            className="h-12 text-base"
                            aria-invalid={error ? true : undefined}
                            aria-describedby="kode-kartu-help"
                        />
                        <Button type="submit" size="lg" className="h-12" disabled={busy}>
                            <Icon name="search" />
                            {t('TesKehadiran.codeButton')}
                        </Button>
                    </div>
                    {error ? (
                        <p id="kode-kartu-help" className="text-sm text-destructive">
                            {error}
                        </p>
                    ) : (
                        <p id="kode-kartu-help" className="text-sm text-muted-foreground">
                            {t('TesKehadiran.codeHelp')}
                        </p>
                    )}
                </form>
                {shown && (
                    <ScanResultCard
                        scan={shown}
                        busy={busy}
                        onClose={() => {
                            setDismissed(scan);
                            refocus();
                        }}
                        onRecordPresent={() => onRecordPresent(shown.applicant.id, refocus)}
                        onMoveHere={() => moveHere(shown)}
                    />
                )}
                {dialog}
            </CardContent>
        </Card>
    );
}
