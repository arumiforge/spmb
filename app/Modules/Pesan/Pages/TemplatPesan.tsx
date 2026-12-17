import { router, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { EmptyState, StatusBadge, useConfirm } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Switch } from '@/components/ui/switch';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';

import type { TemplatPesanProps, TemplateRow } from './pengaturan/types';

/**
 * Pengaturan → Templat Pesan (/admin/pengaturan/templat-pesan, pesan.atur): every WhatsApp template with when it
 * is used (an automatic event or "Dipilih saat mengirim"), on/off and a short preview. The switch posts at once;
 * switching on a template of an automatic event switches the other one of that event off (the server says so in
 * the message). Edit opens the form page; delete asks first.
 */
export default function TemplatPesan() {
    const { templates, links } = usePage<TemplatPesanProps>().props;
    const t = useT();
    const { confirm, dialog } = useConfirm();

    const toggle = (row: TemplateRow, on: boolean) =>
        router.post(row.links.toggle, { aktif: on ? '1' : '0' }, { preserveScroll: true });

    const remove = async (row: TemplateRow) => {
        const ok = await confirm({
            title: t('PesanPengaturan.templates.deleteConfirm', [row.name]),
            description:
                row.active && row.eventLabel
                    ? t('PesanPengaturan.templates.deleteHelpAuto', [row.eventLabel])
                    : t('PesanPengaturan.templates.deleteHelp'),
            confirmLabel: t('PesanPengaturan.templates.delete'),
            cancelLabel: t('PesanPengaturan.templates.cancel'),
            tone: 'destructive',
        });
        if (ok) {
            router.post(row.links.delete, {}, { preserveScroll: true });
        }
    };

    const addButton = (
        <Button asChild className="h-11 sm:h-9">
            <a href={links.create}>
                <Icon name="add-01" />
                {t('PesanPengaturan.templates.add')}
            </a>
        </Button>
    );

    return (
        <div className="flex flex-col gap-4">
            <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <p className="flex items-start gap-2 text-sm text-muted-foreground">
                    <Icon name="security-check" className="mt-0.5 size-4" />
                    {t('PesanPengaturan.templates.privacy')}
                </p>
                <div className="shrink-0">{addButton}</div>
            </div>

            {templates.length === 0 ? (
                <Card>
                    <EmptyState
                        icon="message-multiple-01"
                        title={t('PesanPengaturan.templates.title')}
                        description={t('PesanPengaturan.templates.empty')}
                        action={addButton}
                    />
                </Card>
            ) : (
                <Card className="gap-0 py-0">
                    <ul className="divide-y" aria-label={t('PesanPengaturan.templates.title')}>
                        {templates.map((row) => (
                            <li
                                key={row.id}
                                id={`templat-${row.id}`}
                                className="flex flex-col gap-3 px-4 py-4 sm:flex-row sm:items-start"
                                data-template={row.code}
                            >
                                <div className="min-w-0 flex-1">
                                    <p className="flex flex-wrap items-center gap-2">
                                        <a href={row.links.edit} className="font-medium break-words hover:underline">
                                            {row.name}
                                        </a>
                                        <StatusBadge
                                            group="pesanTemplat"
                                            status={row.active ? 'on' : 'off'}
                                            label={t(
                                                row.active
                                                    ? 'PesanPengaturan.templates.on'
                                                    : 'PesanPengaturan.templates.off',
                                            )}
                                            tone={row.active ? 'success' : 'neutral'}
                                        />
                                    </p>
                                    <p className="mt-1 flex items-center gap-1.5 text-sm text-muted-foreground">
                                        <Icon
                                            name={row.eventLabel ? 'repeat' : 'cursor-01'}
                                            className="size-4 text-muted-foreground"
                                        />
                                        {row.eventLabel
                                            ? t('PesanPengaturan.templates.auto', [row.eventLabel])
                                            : t('PesanPengaturan.templates.manual')}
                                    </p>
                                    <p className="mt-2 line-clamp-2 text-sm break-words">{row.preview}</p>
                                </div>
                                <div className="flex shrink-0 items-center justify-between gap-2 sm:justify-end">
                                    <label className="flex min-h-11 cursor-pointer items-center gap-2 text-sm sm:min-h-0">
                                        <Switch
                                            checked={row.active}
                                            onCheckedChange={(checked) => toggle(row, checked)}
                                            aria-label={
                                                t(
                                                    row.active
                                                        ? 'PesanPengaturan.templates.turnOff'
                                                        : 'PesanPengaturan.templates.turnOn',
                                                ) + ` ${row.name}`
                                            }
                                        />
                                        <span aria-hidden="true">
                                            {t(
                                                row.active
                                                    ? 'PesanPengaturan.templates.on'
                                                    : 'PesanPengaturan.templates.off',
                                            )}
                                        </span>
                                    </label>
                                    <DropdownMenu modal={false}>
                                        <DropdownMenuTrigger asChild>
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="icon"
                                                className="size-11 sm:size-9"
                                                aria-label={t('PesanPengaturan.templates.actionsFor', [row.name])}
                                            >
                                                <Icon name="more-horizontal" />
                                            </Button>
                                        </DropdownMenuTrigger>
                                        <DropdownMenuContent align="end" className="min-w-40">
                                            <DropdownMenuItem asChild>
                                                <a href={row.links.edit}>
                                                    <Icon name="edit-02" />
                                                    {t('PesanPengaturan.templates.edit')}
                                                </a>
                                            </DropdownMenuItem>
                                            <DropdownMenuSeparator />
                                            <DropdownMenuItem variant="destructive" onSelect={() => void remove(row)}>
                                                <Icon name="delete-02" />
                                                {t('PesanPengaturan.templates.delete')}
                                            </DropdownMenuItem>
                                        </DropdownMenuContent>
                                    </DropdownMenu>
                                </div>
                            </li>
                        ))}
                    </ul>
                </Card>
            )}
            {dialog}
        </div>
    );
}

TemplatPesan.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
