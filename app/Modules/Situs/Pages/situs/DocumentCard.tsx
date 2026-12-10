import { Badge } from '@/components/ui/badge';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';

import { FoldText } from './FoldText';
import { dueKey } from './logic';
import type { RequirementDocument } from './types';

const tone = {
    required: 'border-primary/30 bg-primary/10 text-primary',
    neutral: 'border-border bg-muted text-muted-foreground',
    warning: 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-900 dark:bg-amber-950 dark:text-amber-200',
};

/**
 * Badges of a document: required or optional, where it goes (uploaded in the form, on Cek Status, or brought
 * as the original, D-118) and "Boleh menyusul".
 */
export function DocumentBadges({ doc }: { doc: RequirementDocument }) {
    const t = useT();
    const where =
        doc.kind === 'paper'
            ? t('SitusPublik.documents.paper')
            : doc.inForm
              ? t('SitusPublik.documents.upload')
              : t('SitusPublik.documents.uploadLater');

    return (
        <div className="flex flex-wrap gap-1.5" data-testid="document-badges">
            <Badge variant="outline" className={doc.required ? tone.required : tone.neutral}>
                {doc.required ? t('SitusPublik.documents.required') : t('SitusPublik.documents.optional')}
            </Badge>
            <Badge variant="outline" className={tone.neutral}>
                <Icon name={doc.kind === 'paper' ? 'file-01' : 'upload-04'} />
                {where}
            </Badge>
            {doc.mayFollow && (
                <Badge variant="outline" className={tone.warning}>
                    {t('SitusPublik.documents.mayFollow')}
                </Badge>
            )}
        </div>
    );
}

/**
 * A document of the requirements list (D-118): name, badges, description, the file rule and the school's
 * template for uploads, or when the original is brought for paper documents. `compact` is the home teaser.
 */
export function DocumentCard({
    doc,
    heading: Heading = 'h3',
    compact = false,
}: {
    doc: RequirementDocument;
    heading?: 'h3' | 'h4';
    compact?: boolean;
}) {
    const t = useT();

    return (
        <article
            data-testid="document-card"
            data-kind={doc.kind}
            className={cn(
                'flex h-full gap-3 rounded-xl border bg-card text-card-foreground shadow-xs',
                compact ? 'p-4' : 'p-5',
            )}
        >
            <Icon name={doc.kind === 'paper' ? 'file-01' : 'cloud-upload'} className="mt-0.5 size-5 text-primary" />
            <div className="flex min-w-0 flex-1 flex-col gap-2">
                <Heading className="leading-snug font-semibold">
                    <bdi>{doc.name}</bdi>
                </Heading>
                <DocumentBadges doc={doc} />
                {!compact && doc.description && <FoldText text={doc.description} />}
                {doc.kind === 'upload' && doc.formats && doc.maxSize && (
                    <p className="text-sm text-muted-foreground">
                        {t('SitusPublik.documents.fileRule', [doc.formats, doc.maxSize])}
                    </p>
                )}
                {doc.kind === 'paper' && !compact && (
                    <p className="text-sm text-muted-foreground">{t(dueKey(doc.due))}</p>
                )}
                {!compact && doc.template && (
                    <a
                        href={doc.template.url}
                        download
                        className="inline-flex w-fit items-center gap-1.5 rounded-sm text-sm font-medium text-primary hover:underline focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
                    >
                        <Icon name="download-04" className="size-4" />
                        <bdi>{doc.template.label}</bdi>
                    </a>
                )}
            </div>
        </article>
    );
}
