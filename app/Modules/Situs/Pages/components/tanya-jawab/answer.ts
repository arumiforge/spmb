/** Paragraphs of a plain-text answer: blank lines separate paragraphs, single line breaks stay. */
export function answerParagraphs(answer: string): string[] {
    return answer
        .split(/\n\s*\n/)
        .map((paragraph) => paragraph.trim())
        .filter((paragraph) => paragraph !== '');
}
