import { Fragment, type ReactNode } from 'react';

import { PageLink } from './PageLink';
import { safeHref } from './links';

interface AnswerTextProps {
    /** Markdown from the server. */
    text: string;
    whatsappUrl: string | null;
    onNavigate: () => void;
}

type Block =
    { type: 'text'; lines: string[]; heading: boolean } | { type: 'list'; start: number | null; items: string[] };

const BULLET = /^\s*[-*+•]\s+(.*)$/;
const NUMBER = /^\s*(\d{1,3})[.)]\s+(.*)$/;
const HEADING = /^\s*#{1,6}\s+(.*?)\s*#*$/;

/** Bold, italic and links: `**a**`, `*a*`, `[a](/b)`. The link's address holds no space and no bracket. */
const INLINE = /\*\*(.+?)\*\*|\*(?!\s)([^*\n]+?)\*|\[([^\]\n]+)\]\(([^()\s]+)\)/;

function toBlocks(text: string): Block[] {
    const blocks: Block[] = [];
    let open = null as Block | null;

    for (const line of text.split(/\r?\n/)) {
        const bullet = BULLET.exec(line);
        const number = bullet ? null : NUMBER.exec(line);
        const heading = HEADING.exec(line);

        if (line.trim() === '') {
            // A list goes on after an empty line; a paragraph ends.
            open = open?.type === 'list' ? open : null;
        } else if (bullet || number) {
            const ordered = number !== null;

            const list: Extract<Block, { type: 'list' }> =
                open?.type === 'list' && (open.start !== null) === ordered
                    ? open
                    : { type: 'list', start: number ? Number(number[1]) : null, items: [] };

            if (list !== open) {
                blocks.push(list);
                open = list;
            }
            list.items.push((bullet ? bullet[1] : number?.[2]) ?? '');
        } else if (heading) {
            blocks.push({ type: 'text', lines: [heading[1] ?? ''], heading: true });
            open = null;
        } else if (open?.type === 'list' && /^\s{2,}\S/.test(line)) {
            open.items[open.items.length - 1] += ` ${line.trim()}`;
        } else if (open?.type === 'text') {
            open.lines.push(line.trim());
        } else {
            open = { type: 'text', lines: [line.trim()], heading: false };
            blocks.push(open);
        }
    }

    return blocks;
}

function inline(text: string, link: (label: string, url: string) => ReactNode): ReactNode[] {
    const parts: ReactNode[] = [];
    let rest = text;

    for (let match = INLINE.exec(rest); match; match = INLINE.exec(rest)) {
        const [whole, bold, italic, label, url] = match;

        parts.push(rest.slice(0, match.index));
        parts.push(
            <Fragment key={parts.length}>
                {bold !== undefined && <strong className="font-semibold">{inline(bold, link)}</strong>}
                {italic !== undefined && <em>{inline(italic, link)}</em>}
                {label !== undefined && url !== undefined && link(label, url)}
            </Fragment>,
        );
        rest = rest.slice(match.index + whole.length);
    }
    parts.push(rest);

    return parts;
}

/**
 * An answer as React elements: paragraphs, bold, lists and links, everything else as plain text (never HTML). Links
 * lead to this website or the committee's WhatsApp only; any other link keeps its text.
 */
export function AnswerText({ text, whatsappUrl, onNavigate }: AnswerTextProps) {
    const link = (label: string, url: string): ReactNode => {
        const href = safeHref(url, whatsappUrl);

        return href === null ? (
            label
        ) : (
            <PageLink
                href={href}
                onNavigate={onNavigate}
                className="rounded-sm font-medium text-primary underline underline-offset-4 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none dark:text-foreground"
            >
                {label}
            </PageLink>
        );
    };

    return (
        <div dir="auto" className="space-y-2 break-words">
            {toBlocks(text).map((block, index) => {
                if (block.type === 'text') {
                    return (
                        <p key={index} className={block.heading ? 'font-semibold' : undefined}>
                            {block.lines.map((line, row) => (
                                <Fragment key={row}>
                                    {row > 0 && <br />}
                                    {inline(line, link)}
                                </Fragment>
                            ))}
                        </p>
                    );
                }

                const items = block.items.map((item, row) => <li key={row}>{inline(item, link)}</li>);

                return block.start === null ? (
                    <ul key={index} className="list-disc space-y-1 ps-5">
                        {items}
                    </ul>
                ) : (
                    <ol key={index} start={block.start} className="list-decimal space-y-1 ps-5">
                        {items}
                    </ol>
                );
            })}
        </div>
    );
}
