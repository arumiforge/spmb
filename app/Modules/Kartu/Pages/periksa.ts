import type { PublicPageProps } from '@/components/public/types';

export type CardCheckState = 'valid' | 'cancelled' | 'invalid' | 'throttled';

/** Props of Modules\Kartu\Controllers\Periksa::show(); keep in step. */
export type PeriksaProps = PublicPageProps<{
    check: {
        state: CardCheckState;
        number: string | null;
        name: string | null;
        className: string | null;
        wave: string | null;
        /** Staff with pendaftar.view only. */
        staffLink: string | null;
    };
    links: { home: string };
}>;

/** The facts shown for a card: never more than number, name, class and wave (UU PDP). */
export function cardFacts(check: PeriksaProps['check']): { key: string; value: string }[] {
    return (
        [
            ['Kartu.number', check.number],
            ['Kartu.name', check.name],
            ['Kartu.className', check.className],
            ['Kartu.wave', check.wave],
        ] as const
    )
        .filter(([, value]) => value !== null && value !== '' && value !== '-')
        .map(([key, value]) => ({ key, value: value as string }));
}
