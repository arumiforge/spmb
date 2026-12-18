import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';

import type { LanguageSuggestion as Suggestion } from './types';

/**
 * "Continue in English?" (D-109): on an Indonesian page, for a visitor who chose another language before and
 * came from outside the site. Never redirects by itself; both links are full page loads.
 */
export function LanguageSuggestion({ suggestion }: { suggestion: Suggestion }) {
    return (
        <div className="border-b bg-background print:hidden">
            <div
                lang={suggestion.code}
                dir={suggestion.dir}
                className="mx-auto flex max-w-7xl flex-col gap-2 px-4 py-2 text-sm sm:flex-row sm:items-center sm:gap-4 sm:px-6"
            >
                <p className="flex items-center gap-2">
                    <Icon name="globe" className="size-4 text-primary" />
                    {suggestion.text}
                </p>
                <div className="flex flex-wrap items-center gap-2 sm:ms-auto">
                    <Button asChild size="sm">
                        <a href={suggestion.url} hrefLang={suggestion.code}>
                            {suggestion.go}
                            <Icon name="arrow-right-01-round" flipRtl />
                        </a>
                    </Button>
                    <Button asChild size="sm" variant="ghost">
                        <a href={suggestion.stayUrl} lang="id" dir="ltr">
                            {suggestion.stay}
                        </a>
                    </Button>
                </div>
            </div>
        </div>
    );
}
