import type { StatusTone } from '@/components/spmb/status';
import type { SiteChrome } from '@/components/public/types';

import type { RequirementDocument, SiteLinks, WaveStatus } from './types';

/**
 * Small rules shared by the public Situs pages (home, /persyaratan, /jadwal). Pure functions, so they read the
 * same on the server (SSR, D-142) and in the browser.
 */

/** Badge tone per wave status (D-121): the open wave stands out, finished ones step back. */
export const WAVE_TONES: Record<WaveStatus, StatusTone> = {
    belum_dibuka: 'info',
    aktif: 'success',
    ditutup: 'neutral',
    selesai: 'neutral',
};

export function waveTone(status: WaveStatus): StatusTone {
    return WAVE_TONES[status] ?? 'neutral';
}

/** Uploads first, then paper originals; the server order is kept inside each group. */
export function sortDocuments(documents: RequirementDocument[]): RequirementDocument[] {
    return [...documents.filter((d) => d.kind === 'upload'), ...documents.filter((d) => d.kind === 'paper')];
}

/** The home page teaser: at most `limit` documents (uploads first) and how many are left out. */
export function documentTeaser(
    documents: RequirementDocument[],
    limit = 6,
): { shown: RequirementDocument[]; more: number } {
    const sorted = sortDocuments(documents);

    return { shown: sorted.slice(0, limit), more: Math.max(0, sorted.length - limit) };
}

export function splitDocuments(documents: RequirementDocument[]): {
    uploads: RequirementDocument[];
    paper: RequirementDocument[];
} {
    return {
        uploads: documents.filter((d) => d.kind === 'upload'),
        paper: documents.filter((d) => d.kind === 'paper'),
    };
}

/** Language key of a paper document's due moment (SitusPublik.documents.*). */
export function dueKey(due: RequirementDocument['due']): string {
    switch (due) {
        case 'registration':
            return 'SitusPublik.documents.dueRegistration';
        case 'reregistration':
            return 'SitusPublik.documents.dueReregistration';
        default:
            return 'SitusPublik.documents.dueNone';
    }
}

/** Keys of the /persyaratan steps, as the old view listed them (upload with Berkas, card with Kartu). */
export function requirementSteps({
    hasDocuments,
    berkasOn,
    kartuOn,
}: {
    hasDocuments: boolean;
    berkasOn: boolean;
    kartuOn: boolean;
}): string[] {
    const base = 'SitusPublik.persyaratan.steps.';

    return [
        base + (hasDocuments ? 'prepare' : 'prepareNoDocs'),
        base + 'form',
        base + 'number',
        ...(berkasOn ? [base + 'upload'] : []),
        ...(kartuOn ? [base + 'card'] : []),
        base + 'test',
    ];
}

/**
 * The hero's third button: the requirements page, or the guide when there is none. With nothing to do online
 * (no register and no Cek Status: Pendaftaran is off) the guide comes first, as the hero text points to it.
 */
export function heroGuideLink(links: SiteLinks): { kind: 'requirements' | 'guide'; url: string } | null {
    const offline = !links.register && !links.checkStatus;

    if (offline && links.guide) {
        return { kind: 'guide', url: links.guide };
    }

    if (links.requirements) {
        return { kind: 'requirements', url: links.requirements };
    }

    return links.guide ? { kind: 'guide', url: links.guide } : null;
}

export function hasContact(contact: SiteChrome['contact']): boolean {
    return Boolean(contact.address || contact.phone || contact.whatsapp || contact.email);
}

/** Text long enough to fold behind "Lihat selengkapnya" (D-088). */
export function isLongText(text: string | null | undefined, maxChars = 220, maxLines = 4): boolean {
    if (!text) {
        return false;
    }

    return text.length > maxChars || text.split('\n').length > maxLines;
}

/** The next slide index, wrapping around; 0 with fewer than two slides. */
export function nextIndex(index: number, count: number, step = 1): number {
    if (count < 2) {
        return 0;
    }

    return (((index + step) % count) + count) % count;
}
