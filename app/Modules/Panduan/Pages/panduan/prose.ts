/**
 * Typography of the guide HTML (GuideBuilder renders it from the Markdown files in the repository): paragraphs,
 * lists, tables, links, code, quotes and sub-headings, with logical classes so Arabic pages read right to left
 * (D-109). Tailwind has no typography plugin here, so the rules are arbitrary variants on the wrapper.
 */
export const guideProse = [
    'space-y-4 leading-relaxed text-foreground/90',
    '[&_a]:font-medium [&_a]:text-primary [&_a]:underline [&_a]:underline-offset-4 [&_a:hover]:decoration-2',
    '[&_strong]:font-semibold [&_strong]:text-foreground',
    '[&_ul]:list-disc [&_ul]:space-y-1.5 [&_ul]:ps-6 [&_ol]:list-decimal [&_ol]:space-y-1.5 [&_ol]:ps-6',
    '[&_li>ul]:mt-1.5 [&_li>ol]:mt-1.5 [&_li]:ps-1',
    '[&_h3]:pt-2 [&_h3]:text-lg [&_h3]:font-semibold [&_h3]:text-foreground [&_h4]:font-semibold [&_h4]:text-foreground',
    '[&_blockquote]:rounded-lg [&_blockquote]:bg-muted [&_blockquote]:px-4 [&_blockquote]:py-3 [&_blockquote_p]:m-0',
    '[&_code]:rounded [&_code]:bg-muted [&_code]:px-1.5 [&_code]:py-0.5 [&_code]:font-mono [&_code]:text-[0.9em]',
    '[&_pre]:overflow-x-auto [&_pre]:rounded-lg [&_pre]:bg-muted [&_pre]:p-4 [&_pre_code]:bg-transparent [&_pre_code]:p-0',
    '[&_table]:block [&_table]:w-full [&_table]:overflow-x-auto [&_table]:border-collapse [&_table]:text-sm',
    '[&_th]:border [&_th]:bg-muted [&_th]:px-3 [&_th]:py-2 [&_th]:text-start [&_th]:font-semibold',
    '[&_td]:border [&_td]:px-3 [&_td]:py-2 [&_td]:align-top',
    '[&_img]:h-auto [&_img]:max-w-full [&_img]:rounded-lg [&_hr]:my-6',
].join(' ');
