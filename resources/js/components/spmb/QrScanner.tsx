import { useCallback, useEffect, useRef, useState } from 'react';

import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import { cn } from '@/lib/utils';

type Scanner = {
    start: () => Promise<void>;
    stop: () => void;
    destroy: () => void;
};

export interface QrScannerText {
    start: string;
    stop: string;
    starting: string;
    /** No camera, or the page is not on HTTPS. */
    unavailable: string;
    /** The browser refused the camera. */
    denied: string;
    /** Accessible name of the video. */
    video: string;
}

export interface QrScannerProps {
    /** Called with the decoded text (normally the card URL …/kartu/<token>). */
    onResult: (text: string) => void;
    text: QrScannerText;
    /** While true, codes are ignored (e.g. while the page sends the last one). */
    paused?: boolean;
    /** The same code is not reported twice within this time. */
    repeatMs?: number;
    className?: string;
}

type State = 'checking' | 'idle' | 'starting' | 'running' | 'unavailable' | 'denied';

/**
 * Camera QR scanner (D-061): `qr-scanner` (MIT), which uses the browser's BarcodeDetector where available.
 * Loaded on demand, so pages without a scanner never download it. Shows a friendly message instead of the
 * camera when there is none (desktop without webcam, plain HTTP, headless browsers) or when it is refused;
 * the page's text field stays the way in for typed numbers and USB scanners.
 */
export function QrScanner({ onResult, text, paused = false, repeatMs = 3000, className }: QrScannerProps) {
    const video = useRef<HTMLVideoElement>(null);
    const scanner = useRef<Scanner | null>(null);
    const last = useRef({ text: '', at: 0 });
    const pausedRef = useRef(paused);
    const onResultRef = useRef(onResult);
    const [state, setState] = useState<State>('checking');

    useEffect(() => {
        pausedRef.current = paused;
        onResultRef.current = onResult;
    }, [paused, onResult]);

    useEffect(() => {
        let cancelled = false;

        (async () => {
            if (typeof navigator === 'undefined' || !navigator.mediaDevices?.getUserMedia) {
                setState('unavailable');
                return;
            }
            try {
                const { default: QrScannerLib } = await import('qr-scanner');
                const has = await QrScannerLib.hasCamera();
                if (!cancelled) setState(has ? 'idle' : 'unavailable');
            } catch {
                if (!cancelled) setState('unavailable');
            }
        })();

        return () => {
            cancelled = true;
            scanner.current?.destroy();
            scanner.current = null;
        };
    }, []);

    const start = useCallback(async () => {
        if (!video.current) return;
        setState('starting');
        try {
            const { default: QrScannerLib } = await import('qr-scanner');
            const instance = new QrScannerLib(
                video.current,
                (result) => {
                    const decoded = typeof result === 'string' ? result : result.data;
                    const now = Date.now();
                    if (!decoded || pausedRef.current) return;
                    if (decoded === last.current.text && now - last.current.at < repeatMs) return;
                    last.current = { text: decoded, at: now };
                    onResultRef.current(decoded);
                },
                {
                    preferredCamera: 'environment',
                    highlightScanRegion: true,
                    highlightCodeOutline: true,
                    returnDetailedScanResult: true,
                },
            );
            scanner.current = instance;
            await instance.start();
            setState('running');
        } catch (error) {
            scanner.current?.destroy();
            scanner.current = null;
            const message = String(error instanceof Error ? error.message : error);
            setState(/not found|no camera/i.test(message) ? 'unavailable' : 'denied');
        }
    }, [repeatMs]);

    const stop = useCallback(() => {
        scanner.current?.stop();
        scanner.current?.destroy();
        scanner.current = null;
        setState('idle');
    }, []);

    const showVideo = state === 'starting' || state === 'running';
    const message = state === 'unavailable' ? text.unavailable : state === 'denied' ? text.denied : null;

    return (
        <div className={cn('flex flex-col gap-3', className)} data-state={state}>
            <div className={cn('relative overflow-hidden rounded-lg bg-black', !showVideo && 'hidden')}>
                <video
                    ref={video}
                    className="aspect-square w-full object-cover sm:aspect-video"
                    playsInline
                    muted
                    aria-label={text.video}
                />
            </div>
            {message && (
                <p
                    role="status"
                    className="flex items-start gap-2 rounded-md bg-muted p-3 text-sm text-muted-foreground"
                >
                    <Icon name="camera-01" className="mt-0.5" />
                    <span>{message}</span>
                </p>
            )}
            {(state === 'idle' || state === 'denied') && (
                <Button type="button" size="lg" className="h-12 w-full text-base" onClick={start}>
                    <Icon name="camera-01" />
                    {text.start}
                </Button>
            )}
            {state === 'starting' && (
                <Button type="button" size="lg" className="h-12 w-full text-base" disabled>
                    <Icon name="loading" className="animate-spin" />
                    {text.starting}
                </Button>
            )}
            {state === 'running' && (
                <Button type="button" size="lg" variant="outline" className="h-12 w-full text-base" onClick={stop}>
                    <Icon name="stop" />
                    {text.stop}
                </Button>
            )}
        </div>
    );
}
