/** `<title>`: "Page · School", or the school alone. The school name comes from the shared props. */
export function pageTitle(title: string, props: Record<string, unknown> | undefined): string {
    const school = (props?.school as { name?: string } | undefined)?.name || 'SPMB';

    return title ? `${title} · ${school}` : school;
}
