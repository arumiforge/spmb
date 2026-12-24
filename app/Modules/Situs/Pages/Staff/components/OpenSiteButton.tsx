import { Button } from '@/components/ui/button';
import { Icon, type IconName } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

/** Opens a page of the public website in a new tab. */
export function OpenSiteButton({
    href,
    label,
    icon = 'link-square-01',
}: {
    href: string;
    label: string;
    icon?: IconName;
}) {
    const t = useT();

    return (
        <Button asChild variant="outline">
            <a href={href} target="_blank" rel="noreferrer">
                <Icon name={icon} aria-hidden />
                {label}
                <span className="sr-only">{t('SitusAdmin.newTab')}</span>
            </a>
        </Button>
    );
}
