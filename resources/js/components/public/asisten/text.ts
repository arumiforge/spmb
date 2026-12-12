/** Labels of the widget, resolved in the page language by PublicProps::asisten(). */
export type Texts = Record<string, string>;

/** A label of the widget; a gap shows the key, never breaks. */
export function text(texts: Texts, key: string): string {
    return texts[key] ?? key;
}
