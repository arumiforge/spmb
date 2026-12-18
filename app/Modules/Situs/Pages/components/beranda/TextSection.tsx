import { HomeSection } from './HomeSection';

/** A block of plain text the school wrote in `site.home_sections` (no HTML: line breaks only). */
export function TextSection({
    index,
    title,
    body,
    muted,
}: {
    index: number;
    title: string | null;
    body: string;
    muted: boolean;
}) {
    return (
        <HomeSection id={`text-${index}`} title={title ?? ''} muted={muted}>
            <p className="max-w-3xl whitespace-pre-line text-muted-foreground sm:text-lg" dir="auto">
                {body}
            </p>
        </HomeSection>
    );
}
