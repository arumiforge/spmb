import type { FormRow } from './rows';
import type { FooterLinkRow, SitePage } from './tampilan';

/** The choice "another address" of a footer link: the reader types the address. */
export const OTHER_ADDRESS = 'lain';

/** A footer link in the form: `target` holds a page of the website, or OTHER_ADDRESS with the address in `url`. */
export interface FooterLinkForm extends FooterLinkRow, FormRow {
    target: string;
}

export function targetOf(url: string, pages: readonly SitePage[]): string {
    return pages.some((page) => page.path === url) ? url : OTHER_ADDRESS;
}

/** The address a visitor goes to. */
export function addressOf(link: Pick<FooterLinkForm, 'target' | 'url'>): string {
    return link.target === OTHER_ADDRESS ? link.url : link.target;
}

/** What is sent to the server. */
export function toFooterLink(link: FooterLinkForm): FooterLinkRow {
    return {
        label: link.label,
        label_en: link.label_en,
        label_ar: link.label_ar,
        url: addressOf(link),
        active: link.active,
    };
}
