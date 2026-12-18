import { useState } from 'react';

import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import { getTheme, setTheme, type Theme } from '@/lib/theme';

import { shellText } from './text';

/** Switches between the light (default) and dark theme; the choice is kept in this browser (D-142). */
export function ThemeToggle() {
    const [theme, setState] = useState<Theme>(() => getTheme());
    const next: Theme = theme === 'dark' ? 'light' : 'dark';
    const label = next === 'dark' ? shellText.darkMode : shellText.lightMode;

    return (
        <Button
            variant="ghost"
            size="icon"
            title={label}
            aria-label={label}
            onClick={() => {
                setTheme(next);
                setState(next);
            }}
        >
            <Icon name={next === 'dark' ? 'moon' : 'sun-01'} className="size-5" />
        </Button>
    );
}
