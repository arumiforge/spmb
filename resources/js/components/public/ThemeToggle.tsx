import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

/**
 * Light/dark switch (light by default, D-078), remembered per browser in localStorage `spmb-theme` and applied
 * before paint by the root view. Both icons are rendered and CSS picks one, so the server HTML always matches.
 */
export function ThemeToggle() {
    const t = useT();

    const toggle = () => {
        const dark = document.documentElement.classList.toggle('dark');

        try {
            localStorage.setItem('spmb-theme', dark ? 'dark' : 'light');
        } catch {
            // Storage blocked: the choice lasts for this page only.
        }
    };

    return (
        <Button type="button" variant="ghost" size="icon" onClick={toggle} title={t('App.toggleTheme')}>
            <Icon name="moon" className="size-5 dark:hidden" />
            <Icon name="sun-01" className="hidden size-5 dark:block" />
            <span className="sr-only">{t('App.toggleTheme')}</span>
        </Button>
    );
}
