import { Link } from '@inertiajs/react';
import { useEffect, useRef, useState, type FormEvent } from 'react';

import { StatusBadge, useConfirm } from '@/components/spmb';
import { QrScanner } from '@/components/spmb/QrScanner';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

import { isWaiting } from './roster';
import { FoundList } from './FoundList';
import type { Found, ShownPerson } from './types';

/** Whether the device has a mouse or trackpad (keep the field focused for USB scanners, but never open
 *  the on-screen keyboard on phones by focusing it). */
const finePointer = () => typeof window !== 'undefined' && window.matchMedia?.('(pointer: fine)').matches === true;

export interface ScanPanelProps {
    shown: ShownPerson | null;
    /** Several people match the number. */
    found: Found | null;
    /** Why the last card or number was refused. */
    refusal: string | null;
    sessionFull: boolean;
    /** `tes.atur`: may seat someone although the session is full. */
    manages: boolean;
    busy: boolean;
    /** Sends a scanned or typed code; `done` runs when the visit ends. */
    onLookup: (code: string, done: (refused: boolean) => void) => void;
    onRecordPresent: (registrationId: number, done: () => void) => void;
    onMoveHere: (registrationId: number, allowFull: boolean, done: () => void) => void;
}

/** Who was scanned, and the one big button for what comes next. */
function PersonCard({
    shown,
    sessionFull,
    manages,
    busy,
    onClose,
    onRecordPresent,
    onMoveHere,
}: {
    shown: ShownPerson;
    sessionFull: boolean;
    manages: boolean;
    busy: boolean;
    onClose: () => void;
    onRecordPresent: () => void;
    onMoveHere: (allowFull: boolean) => void;
}) {
    const t = useT();
    const [allowFull, setAllowFull] = useState(false);
    const details = [
        shown.number,
        shown.className,
        shown.seat !== null ? t('TesKehadiran.ui.seat', { number: shown.seat }) : '',
    ].filter(Boolean);
    const elsewhere = shown.state !== 'here';
    const needsTick = elsewhere && sessionFull && manages && shown.obstacle === null;

    return (
        <div
            role="region"
            aria-label={shown.name}
            className={
                elsewhere
                    ? 'flex flex-col gap-3 rounded-lg border border-amber-300 bg-amber-50 p-4 dark:border-amber-800 dark:bg-amber-950'
                    : 'flex flex-col gap-3 rounded-lg border bg-muted/40 p-4'
            }
        >
            <div className="relative flex items-start gap-3">
                {shown.photo && (
                    <img
                        src={shown.photo}
                        alt={t('TesKehadiran.ui.photoAlt', { name: shown.name })}
                        className="h-24 w-18 shrink-0 rounded-md border object-cover"
                    />
                )}
                <div className="min-w-0 flex-1">
                    <p className="pe-8 text-base leading-tight font-semibold break-words sm:text-lg">{shown.name}</p>
                    <p className="text-sm text-muted-foreground">
                        {details.map((detail, index) => (
                            <span key={detail}>
                                {index > 0 && ' · '}
                                <span className="whitespace-nowrap">{detail}</span>
                            </span>
                        ))}
                    </p>
                </div>
                <Button
                    type="button"
                    variant="ghost"
                    size="icon"
                    className="absolute -end-3 -top-3 size-11"
                    onClick={onClose}
                    aria-label={t('TesKehadiran.ui.close')}
                >
                    <Icon name="cancel-01" />
                </Button>
            </div>

            {shown.state === 'here' && shown.status && (
                <>
                    <div className="flex flex-wrap items-center gap-2">
                        <StatusBadge group="test" status={shown.status} />
                        {shown.status === 'finished' && <span className="text-sm">{t('TesKehadiran.ui.done')}</span>}
                    </div>
                    {shown.status === 'present' && shown.attendedAt && (
                        <p className="flex items-start gap-2 text-sm">
                            <Icon name="user-check-01" className="mt-0.5 text-emerald-700 dark:text-emerald-300" />
                            <span>
                                {t('TesKehadiran.ui.nowPresent', { name: shown.name, time: shown.attendedAt })}
                                <br />
                                {t('TesKehadiran.ui.nextScan')}
                            </span>
                        </p>
                    )}
                    {(isWaiting(shown.status) || shown.status === 'absent') && (
                        <Button
                            type="button"
                            size="lg"
                            className="h-14 w-full text-base"
                            disabled={busy}
                            onClick={onRecordPresent}
                        >
                            <Icon name="user-check-01" className="size-5" />
                            {t('TesKehadiran.ui.recordPresent')}
                        </Button>
                    )}
                </>
            )}

            {elsewhere && (
                <>
                    <p className="flex items-start gap-2 text-sm">
                        <Icon name="alert-02" className="mt-0.5 text-amber-700 dark:text-amber-300" />
                        <span>
                            {shown.message}
                            {shown.other && (
                                <>
                                    <br />
                                    {shown.other.label}
                                </>
                            )}
                        </span>
                    </p>
                    {shown.obstacle && <p className="text-sm font-medium">{shown.obstacle}</p>}
                    {needsTick && (
                        <div className="flex flex-col gap-1 text-sm">
                            <p className="font-medium">{t('TesKehadiran.ui.sessionFull')}</p>
                            <Label className="flex min-h-11 items-center gap-3">
                                <Checkbox
                                    checked={allowFull}
                                    onCheckedChange={(checked) => setAllowFull(checked === true)}
                                    aria-describedby="walau-penuh-help"
                                />
                                {t('TesKehadiran.ui.allowFull')}
                            </Label>
                            <p id="walau-penuh-help" className="text-muted-foreground">
                                {t('TesKehadiran.ui.allowFullHint')}
                            </p>
                        </div>
                    )}
                    <div className="flex flex-col gap-2">
                        {shown.obstacle === null && (
                            <Button
                                type="button"
                                size="lg"
                                className="h-auto min-h-12 w-full py-2 whitespace-normal"
                                disabled={busy || (needsTick && !allowFull)}
                                onClick={() => onMoveHere(allowFull)}
                            >
                                <Icon name="user-arrow-left-right" />
                                {t(
                                    shown.state === 'elsewhere'
                                        ? 'TesKehadiran.ui.moveHere'
                                        : 'TesKehadiran.ui.assignHere',
                                )}
                            </Button>
                        )}
                        {shown.other && (
                            <Button asChild variant="outline" size="lg" className="h-11 w-full">
                                <Link href={shown.other.url}>{t('TesKehadiran.ui.openOther')}</Link>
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
export function ScanPanel({
    shown,
    found,
    refusal,
    sessionFull,
    manages,
    busy,
    onLookup,
    onRecordPresent,
    onMoveHere,
}: ScanPanelProps) {
    const t = useT();
    const input = useRef<HTMLInputElement>(null);
    const result = useRef<HTMLDivElement>(null);
    const [code, setCode] = useState('');
    const [missing, setMissing] = useState(false);
    const error = missing ? t('TesKehadiran.ui.codeRequired') : refusal;
    // Every visit brings a new object (or none), so closing hides only the one on screen.
    const [dismissed, setDismissed] = useState<ShownPerson | null>(null);
    const person = shown !== dismissed ? shown : null;
    const { confirm, dialog } = useConfirm();

    const refocus = () => {
        if (finePointer()) input.current?.focus();
    };

    // USB scanners type into the focused field; on phones the on-screen keyboard stays closed.
    useEffect(() => {
        if (finePointer()) input.current?.focus();
    }, []);

    // On a phone the camera picture may push the answer below the screen.
    const personId = person?.id;
    useEffect(() => {
        if (personId !== undefined) result.current?.scrollIntoView?.({ block: 'nearest' });
    }, [personId]);

    const lookup = (value: string) => {
        const trimmed = value.trim();
        if (trimmed === '') {
            setMissing(true);
            input.current?.focus();
            return;
        }
        setMissing(false);
        onLookup(trimmed, (refused) => {
            // A refused number stays to be corrected, selected so that the next scan replaces it.
            if (!refused) setCode('');
            refocus();
            if (refused) input.current?.select();
        });
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();
        lookup(code);
    };

    const moveHere = async (target: ShownPerson, allowFull: boolean) => {
        const moving = target.state === 'elsewhere';
        const ok = await confirm({
            title: t(moving ? 'TesKehadiran.ui.moveTitle' : 'TesKehadiran.ui.assignTitle'),
            description: t(moving ? 'TesKehadiran.ui.moveConfirm' : 'TesKehadiran.ui.assignConfirm', {
                name: target.name,
            }),
            confirmLabel: t(moving ? 'TesKehadiran.ui.moveHere' : 'TesKehadiran.ui.assignHere'),
        });
        if (ok) onMoveHere(target.id, allowFull, refocus);
    };

    return (
        <Card className="gap-4">
            <CardHeader>
                <CardTitle>
                    <h2 className="flex items-center gap-2">
                        <Icon name="qr-code" />
                        {t('TesKehadiran.ui.scanTitle')}
                    </h2>
                </CardTitle>
                <CardDescription>{t('TesKehadiran.ui.scanIntro')}</CardDescription>
            </CardHeader>
            <CardContent className="flex flex-col gap-4">
                <QrScanner
                    paused={busy}
                    onResult={lookup}
                    text={{
                        start: t('TesKehadiran.ui.cameraStart'),
                        stop: t('TesKehadiran.ui.cameraStop'),
                        starting: t('TesKehadiran.ui.cameraStarting'),
                        unavailable: t('TesKehadiran.ui.cameraNone'),
                        denied: t('TesKehadiran.ui.cameraDenied'),
                        video: t('TesKehadiran.ui.cameraVideo'),
                    }}
                />
                <form onSubmit={submit} className="flex flex-col gap-2" noValidate>
                    <Label htmlFor="kode-kartu">{t('TesKehadiran.ui.codeLabel')}</Label>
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
                            className="h-12 text-base"
                            aria-invalid={error ? true : undefined}
                            aria-describedby="kode-kartu-help"
                        />
                        <Button type="submit" size="lg" className="h-12" disabled={busy}>
                            <Icon name="search" />
                            {t('TesKehadiran.ui.codeButton')}
                        </Button>
                    </div>
                    {error ? (
                        <p id="kode-kartu-help" className="text-sm text-destructive">
                            {error}
                        </p>
                    ) : (
                        <p id="kode-kartu-help" className="text-sm text-muted-foreground">
                            {t('TesKehadiran.ui.codeHelp')}
                        </p>
                    )}
                </form>
                <div ref={result} aria-live="polite" className="flex scroll-mb-4 flex-col gap-4 empty:hidden">
                    {found && <FoundList found={found} preserveState />}
                    {person && (
                        <PersonCard
                            key={person.id}
                            shown={person}
                            sessionFull={sessionFull}
                            manages={manages}
                            busy={busy}
                            onClose={() => {
                                setDismissed(person);
                                refocus();
                            }}
                            onRecordPresent={() => onRecordPresent(person.id, refocus)}
                            onMoveHere={(allowFull) => moveHere(person, allowFull)}
                        />
                    )}
                </div>
                {dialog}
            </CardContent>
        </Card>
    );
}
