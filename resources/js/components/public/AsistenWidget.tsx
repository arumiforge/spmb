import { type ComponentType, type RefObject, useRef, useState } from 'react';

import { Icon } from '@/icons/Icon';
import { cn } from '@/lib/utils';

import type { AsistenProps } from './types';

type Panel = ComponentType<{
    asisten: AsistenProps;
    open: boolean;
    onOpenChange: (open: boolean) => void;
    launcher: RefObject<HTMLButtonElement | null>;
}>;

/**
 * "Tanya Asisten" (D-110): the button in the corner of public and applicant pages. A page view only shows this
 * button: the chat's code loads on the first tap and nothing is sent or stored before the visitor asks something.
 * The button follows the screen and stops above the footer; its strip keeps the end of the page free, so it never
 * hides the footer, the language links or the last button of a form.
 */
export function AsistenWidget({ asisten }: { asisten: AsistenProps }) {
    const { texts } = asisten;
    const [Loaded, setLoaded] = useState<Panel | null>(null);
    const [open, setOpen] = useState(false);
    const [status, setStatus] = useState<'idle' | 'loading' | 'failed'>('idle');
    const launcher = useRef<HTMLButtonElement>(null);

    const launch = async () => {
        if (status === 'loading') {
            return;
        }

        if (!Loaded) {
            setStatus('loading');

            try {
                const module = await import('./asisten/AsistenPanel');
                setLoaded(() => module.default);
            } catch {
                setStatus('failed');

                return;
            }
        }

        setStatus('idle');
        setOpen(true);
    };

    return (
        <>
            <div
                data-testid="asisten-widget"
                className="pointer-events-none sticky bottom-0 z-30 flex flex-col items-end gap-2 px-4 pt-3 pb-[calc(1rem+env(safe-area-inset-bottom))] md:px-6 print:hidden"
            >
                <p
                    role="status"
                    className="pointer-events-auto max-w-72 rounded-lg border bg-popover px-3 py-2 text-sm text-popover-foreground shadow-lg empty:hidden"
                >
                    {status === 'failed' && texts.openFailed}
                </p>
                <button
                    ref={launcher}
                    type="button"
                    aria-haspopup="dialog"
                    aria-expanded={open}
                    aria-busy={status === 'loading'}
                    onClick={() => void launch()}
                    className={cn(
                        'pointer-events-auto inline-flex h-14 min-w-14 items-center justify-center gap-2 rounded-full bg-primary px-3.5 text-sm font-semibold text-primary-foreground shadow-lg ring-2 ring-background transition-colors hover:bg-primary/90 focus-visible:outline-3 focus-visible:outline-offset-3 focus-visible:outline-ring md:pe-5',
                        open && 'invisible',
                    )}
                >
                    {status === 'loading' ? (
                        <Icon name="loading" className="size-7 motion-safe:animate-spin" />
                    ) : asisten.picture ? (
                        <img
                            src={asisten.picture}
                            alt=""
                            width={40}
                            height={40}
                            decoding="async"
                            className="-m-1.5 size-10 rounded-full object-cover"
                        />
                    ) : (
                        <Icon name="message-question" className="size-7" />
                    )}
                    <span className="sr-only md:not-sr-only">{texts.title}</span>
                </button>
            </div>
            {Loaded && <Loaded asisten={asisten} open={open} onOpenChange={setOpen} launcher={launcher} />}
        </>
    );
}
