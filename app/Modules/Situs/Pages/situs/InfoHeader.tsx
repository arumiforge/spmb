import { useT } from '@/lib/i18n';

import { PublicCrumbs } from '@modules/Pendaftaran/Pages/daftar/PublicCrumbs';

/** Breadcrumbs (Beranda › title), the one h1, the academic year and the intro of an information page. */
export function InfoHeader({
    home,
    title,
    academicYear,
    intro,
}: {
    home: string;
    title: string;
    academicYear: string;
    intro: string;
}) {
    const t = useT();

    return (
        <div className="flex flex-col gap-4">
            <PublicCrumbs items={[{ label: t('App.home'), url: home }, { label: title }]} />
            <header className="flex max-w-3xl flex-col gap-2">
                <h1 className="text-3xl font-bold tracking-tight text-balance sm:text-4xl">{title}</h1>
                {academicYear && (
                    <p className="text-lg font-semibold text-primary">
                        {t('SitusPublik.common.academicYear', [academicYear])}
                    </p>
                )}
                <p className="text-lg text-muted-foreground">{intro}</p>
            </header>
        </div>
    );
}
