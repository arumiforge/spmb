import type { DaftarSelesaiProps } from './types';

export type PaperDue = DaftarSelesaiProps['paperDocuments'][number]['due'];

/** Paper documents grouped by when they are due (registration first), empty groups left out. */
export function groupPaper(documents: DaftarSelesaiProps['paperDocuments']): { due: PaperDue; names: string[] }[] {
    return (['registration', 'reregistration'] as const)
        .map((due) => ({ due, names: documents.filter((item) => item.due === due).map((item) => item.name) }))
        .filter((group) => group.names.length > 0);
}
