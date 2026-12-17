import { useRef, useState, type FormEvent } from 'react';

import { QrScanner } from '@/components/spmb/QrScanner';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

/** Whether the device has a mouse or trackpad (keep the field focused for USB scanners, but never open the
 *  on-screen keyboard on phones by focusing it). */
const finePointer = () => typeof window !== 'undefined' && window.matchMedia?.('(pointer: fine)').matches === true;

export interface LookupPanelProps {
    /** Error from the server for the field (not found, not eligible and why). */
    error: string | null;
    maxLength: number;
    busy: boolean;
    /** Sends a typed or scanned code. */
    onLookup: (code: string) => void;
}

/**
 * The desk's way in: the camera scanner for the card QR, and one field for the registration number or a code
 * typed or sent by a USB scanner (kept focused on computers).
 */
export function LookupPanel({ error, maxLength, busy, onLookup }: LookupPanelProps) {
    const t = useT();
    const input = useRef<HTMLInputElement>(null);
    const [code, setCode] = useState('');
    const [local, setLocal] = useState<string | null>(null);
    const shown = local ?? error;

    const lookup = (value: string) => {
        const trimmed = value.trim();
        if (trimmed === '') {
            setLocal(t('DaftarUlang.lookup.required'));
            input.current?.focus();
            return;
        }
        setLocal(null);
        onLookup(trimmed);
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();
        lookup(code);
    };

    return (
        <Card className="gap-4">
            <CardHeader>
                <CardTitle>
                    <h2 className="flex items-center gap-2">
                        <Icon name="qr-code" />
                        {t('DaftarUlang.lookup.title')}
                    </h2>
                </CardTitle>
                <CardDescription>{t('DaftarUlang.lookup.scanIntro')}</CardDescription>
            </CardHeader>
            <CardContent className="flex flex-col gap-4">
                <QrScanner
                    paused={busy}
                    onResult={lookup}
                    text={{
                        start: t('DaftarUlang.camera.start'),
                        stop: t('DaftarUlang.camera.stop'),
                        starting: t('DaftarUlang.camera.starting'),
                        unavailable: t('DaftarUlang.camera.none'),
                        denied: t('DaftarUlang.camera.denied'),
                        video: t('DaftarUlang.camera.video'),
                    }}
                />
                <form onSubmit={submit} className="flex flex-col gap-2" noValidate>
                    <Label htmlFor="kode-daftar-ulang">{t('DaftarUlang.lookup.label')}</Label>
                    <div className="flex gap-2">
                        <Input
                            ref={input}
                            id="kode-daftar-ulang"
                            name="kode"
                            value={code}
                            onChange={(event) => setCode(event.target.value)}
                            autoComplete="off"
                            autoCapitalize="characters"
                            enterKeyHint="search"
                            maxLength={maxLength}
                            // USB scanners type into the focused field; on phones the keyboard stays closed.
                            autoFocus={finePointer()}
                            className="h-12 text-base"
                            aria-invalid={shown ? true : undefined}
                            aria-describedby="kode-daftar-ulang-help"
                        />
                        <Button type="submit" size="lg" className="h-12" disabled={busy}>
                            <Icon name={busy ? 'loading' : 'search'} className={busy ? 'animate-spin' : undefined} />
                            {t('DaftarUlang.lookup.button')}
                        </Button>
                    </div>
                    {shown ? (
                        <p id="kode-daftar-ulang-help" role="alert" className="text-sm text-destructive">
                            {shown}
                        </p>
                    ) : (
                        <p id="kode-daftar-ulang-help" className="text-sm text-muted-foreground">
                            {t('DaftarUlang.lookup.help')}
                        </p>
                    )}
                </form>
            </CardContent>
        </Card>
    );
}
