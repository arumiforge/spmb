/**
 * `<title>`: "Page · School", or the school alone. The school name comes from the shared props. A title that already
 * names the school (e.g. a home page title a school wrote itself in `site.seo.title`) stays as it is.
 */
export function pageTitle(title: string, props: Record<string, unknown> | undefined): string {
    const school = (props?.school as { name?: string } | undefined)?.name || 'SPMB';

    if (!title) {
        return school;
    }

    return title.toLocaleLowerCase().includes(school.toLocaleLowerCase()) ? title : `${title} · ${school}`;
}
