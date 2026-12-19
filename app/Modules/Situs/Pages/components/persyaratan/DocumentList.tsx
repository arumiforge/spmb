import { usePage } from '@inertiajs/react';

import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Icon, type IconName } from '@/icons/Icon';
import { useT } from '@/lib/i18n';
import type { SharedProps } from '@/types';

import { fileFormats, fileSize } from './format';
import { EmptyNote, Section } from './Section';

type DocumentItem = App.Modules.Situs.Data.PersyaratanDocumentData;

const GROUPS: Array<{ kind: DocumentItem['kind']; icon: IconName }> = [
    { kind: 'upload', icon: 'cloud-upload' },
    { kind: 'paper', icon: 'file-01' },
];

/** Documents to prepare, in two groups: uploaded in the form, and brought to the school on paper. */
export function DocumentList({ documents }: { documents: DocumentItem[] }) {
    const t = useT();

    return (
        <Section
            id="berkas"
            icon="file-verified"
            title={t('SitusPersyaratan.documents.title')}
            lead={documents.length > 0 ? t('SitusPersyaratan.documents.lead') : undefined}
        >
            {documents.length === 0 ? (
                <EmptyNote>{t('SitusPersyaratan.documents.empty')}</EmptyNote>
            ) : (
                <div className="grid gap-4 lg:grid-cols-2">
                    {GROUPS.map(({ kind, icon }) => {
                        const items = documents.filter((document) => document.kind === kind);

                        return items.length === 0 ? null : (
                            <Card key={kind} data-group={kind}>
                                <CardHeader>
                                    <CardTitle className="flex items-center gap-2 text-base">
                                        <Icon name={icon} className="size-5 text-primary" />
                                        <h3>{t(`SitusPersyaratan.documents.${kind}.title`)}</h3>
                                    </CardTitle>
                                    <p className="text-sm text-muted-foreground">
                                        {t(`SitusPersyaratan.documents.${kind}.text`)}
                                    </p>
                                </CardHeader>
                                <CardContent>
                                    <ul className="divide-y">
                                        {items.map((document) => (
                                            <DocumentRow key={document.code} document={document} />
                                        ))}
                                    </ul>
                                </CardContent>
                            </Card>
                        );
                    })}
                </div>
            )}
        </Section>
    );
}

function DocumentRow({ document }: { document: DocumentItem }) {
    const t = useT();
    const { locale } = usePage<SharedProps>().props;
    const limit = fileSize(document.maxSizeKb, locale);

    return (
        <li className="py-3 first:pt-0 last:pb-0">
            <div className="flex flex-wrap items-center gap-2">
                <span className="font-medium break-words">{document.name}</span>
                <Badge variant={document.required ? 'default' : 'secondary'}>
                    {t(
                        document.required
                            ? 'SitusPersyaratan.documents.required'
                            : 'SitusPersyaratan.documents.optional',
                    )}
                </Badge>
                {document.due === 'reregistration' && (
                    <Badge variant="outline">{t('SitusPersyaratan.documents.reregistration')}</Badge>
                )}
            </div>
            {document.description && <p className="mt-1 text-sm text-muted-foreground">{document.description}</p>}
            {document.kind === 'upload' && document.extensions.length > 0 && (
                <p className="mt-1 text-xs text-muted-foreground">
                    {t('SitusPersyaratan.documents.formats', {
                        formats: fileFormats(document.extensions),
                        size: t(`SitusPersyaratan.size.${limit.unit}`, { size: limit.size }),
                    })}
                </p>
            )}
            {document.exampleUrl && (
                <a
                    href={document.exampleUrl}
                    className="mt-2 inline-flex items-center gap-1 text-sm font-medium text-primary underline-offset-4 hover:underline"
                >
                    <Icon name="file-download" className="size-4" />
                    {document.exampleLabel ?? t('SitusPersyaratan.documents.example')}
                </a>
            )}
        </li>
    );
}
