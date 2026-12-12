import type { ReactNode } from 'react';

import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

import { uploadedText, type ViewerFile } from './documents';

/**
 * A stored file shown inline: an image, or a PDF in a frame (the viewer route sends it with
 * `Content-Disposition: inline`), with its name, size, upload time and a "Buka di tab baru" link.
 */
export function FileViewer({ file, alt }: { file: ViewerFile; alt: string }) {
    const t = useT();

    return (
        <div className="flex min-w-0 flex-col gap-3">
            <div className="flex min-h-48 items-center justify-center overflow-hidden rounded-md border bg-muted/40">
                {file.isImage ? (
                    <img src={file.url} alt={alt} className="max-h-[60vh] w-auto max-w-full object-contain" />
                ) : file.isPdf ? (
                    <iframe src={file.url} title={file.name} className="h-[60vh] w-full bg-background" />
                ) : (
                    <p className="p-6 text-center text-sm text-muted-foreground">{t('Berkas.pdfFallback')}</p>
                )}
            </div>
            <div className="flex flex-wrap items-center justify-between gap-2">
                <div className="min-w-0 text-sm">
                    <p className="truncate font-medium">{file.name}</p>
                    <p className="text-muted-foreground">{t('Berkas.fileLine', [file.size, uploadedText(t, file)])}</p>
                </div>
                <Button variant="outline" size="sm" asChild>
                    <a href={file.url} target="_blank" rel="noopener noreferrer">
                        <Icon name="link-square-01" />
                        {t('Berkas.openNewTab')}
                    </a>
                </Button>
            </div>
        </div>
    );
}

export interface FileDialogProps {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    title: ReactNode;
    description: ReactNode;
    children: ReactNode;
    /** Wide layout for the viewer next to a form. */
    wide?: boolean;
}

/** Dialog shell of the document actions: scrolls inside on small screens. */
export function FileDialog({ open, onOpenChange, title, description, children, wide = false }: FileDialogProps) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent
                className={
                    wide
                        ? 'max-h-[calc(100dvh-2rem)] overflow-y-auto sm:max-w-5xl'
                        : 'max-h-[calc(100dvh-2rem)] overflow-y-auto sm:max-w-xl'
                }
            >
                <DialogHeader>
                    <DialogTitle>{title}</DialogTitle>
                    <DialogDescription>{description}</DialogDescription>
                </DialogHeader>
                {children}
            </DialogContent>
        </Dialog>
    );
}

/** "Lihat" dialog: the file only. */
export function ViewerDialog({
    file,
    title,
    applicant,
    onClose,
}: {
    file: ViewerFile | null;
    title: string;
    applicant: string;
    onClose: () => void;
}) {
    const t = useT();

    return (
        <FileDialog
            open={file !== null}
            onOpenChange={(open) => !open && onClose()}
            title={title}
            description={applicant}
            wide
        >
            {file && <FileViewer file={file} alt={t('Berkas.imageAlt', [title, applicant])} />}
        </FileDialog>
    );
}
