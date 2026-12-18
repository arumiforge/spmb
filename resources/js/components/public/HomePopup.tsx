import { useEffect, useState } from 'react';

import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

import { rememberPopup, shouldShowPopup } from './popup-memory';
import type { HomePopupData } from './types';

/**
 * Home page popup (Situs "Popup beranda"; shadcn studio offer-modal, adapted). Opens shortly after load unless
 * the visitor already closed this version; closing remembers it. The admin preview always opens and remembers
 * nothing. Never part of the server HTML: it opens in the browser only.
 */
export function HomePopup({ popup }: { popup: HomePopupData }) {
    const t = useT();
    const [open, setOpen] = useState(false);

    useEffect(() => {
        if (!popup.preview && !shouldShowPopup(popup.version, popup.frequency)) {
            return;
        }

        const timer = window.setTimeout(() => setOpen(true), 400);

        return () => window.clearTimeout(timer);
    }, [popup.preview, popup.version, popup.frequency]);

    const keep = () => {
        if (!popup.preview) {
            rememberPopup(popup.version);
        }
    };

    const change = (next: boolean) => {
        setOpen(next);

        if (!next) {
            keep();
        }
    };

    return (
        <Dialog open={open} onOpenChange={change}>
            <DialogContent
                closeLabel={t('Publik.popup.closeLabel')}
                className="max-h-[90svh] grid-rows-[auto_minmax(0,1fr)_auto] gap-0 p-0 sm:max-w-xl"
            >
                <DialogHeader className="border-b p-4 pe-12 sm:px-5">
                    <DialogTitle className="text-lg sm:text-xl">
                        <bdi>{popup.title}</bdi>
                    </DialogTitle>
                    <DialogDescription className="sr-only">{popup.title}</DialogDescription>
                </DialogHeader>
                <div className="space-y-4 overflow-y-auto p-4 sm:p-5">
                    {popup.preview && (
                        <p className="flex items-start gap-2 rounded-md bg-muted p-3 text-sm">
                            <Icon name="view" className="mt-0.5 size-4" />
                            {t('Publik.popup.preview')}
                        </p>
                    )}
                    {popup.image && (
                        <img
                            src={popup.image}
                            alt=""
                            className="mx-auto h-auto max-h-[50vh] w-auto max-w-full rounded-md object-contain"
                        />
                    )}
                    {popup.html && (
                        <div
                            dir="auto"
                            className="space-y-3 text-base leading-relaxed text-muted-foreground [&_a]:text-primary [&_a]:underline [&_ol]:list-decimal [&_ol]:ps-6 [&_ul]:list-disc [&_ul]:ps-6"
                            dangerouslySetInnerHTML={{ __html: popup.html }}
                        />
                    )}
                </div>
                <DialogFooter className="border-t p-4 sm:px-5">
                    <DialogClose asChild>
                        <Button type="button" variant="outline">
                            {t('Publik.popup.close')}
                        </Button>
                    </DialogClose>
                    {popup.attachment && (
                        <Button asChild variant="outline">
                            <a href={popup.attachment.url} download={popup.attachment.name}>
                                <Icon name="download-04" />
                                {t('Publik.popup.download')}
                            </a>
                        </Button>
                    )}
                    {popup.button && (
                        <Button asChild>
                            <a
                                href={popup.button.url}
                                onClick={keep}
                                target={popup.button.external ? '_blank' : undefined}
                                rel={popup.button.external ? 'noopener' : undefined}
                            >
                                {popup.button.label}
                                <Icon
                                    name={popup.button.external ? 'link-01' : 'arrow-right-01-round'}
                                    flipRtl={!popup.button.external}
                                />
                                {popup.button.external && <span className="sr-only">{t('Publik.news.newTab')}</span>}
                            </a>
                        </Button>
                    )}
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
