import { usePage } from '@inertiajs/react';

import {
    Sidebar,
    SidebarContent,
    SidebarGroup,
    SidebarGroupContent,
    SidebarGroupLabel,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { Icon } from '@/icons/Icon';
import { menuIcon } from '@/lib/menu-icons';
import type { SharedProps } from '@/types';

import { shellText } from './text';

/**
 * Sidebar of the admin shell (shadcn studio dashboard-sidebar), built from the `menu` shared prop: groups in
 * server order, the unnamed group first without a heading. Items are plain links while most admin pages
 * are still PHP views; they can become Inertia links once the pages they open are React.
 */
export function AppSidebar() {
    const { menu, school, urls } = usePage<SharedProps>().props;

    return (
        <Sidebar title={shellText.mainMenu} collapsible="icon">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton asChild size="lg" tooltip={school.name}>
                            <a href={urls.dashboard}>
                                {school.logo ? (
                                    <img src={school.logo} alt="" className="size-8 shrink-0 object-contain" />
                                ) : (
                                    <Icon name="school" className="size-8! text-primary" />
                                )}
                                <span className="flex min-w-0 flex-col leading-tight">
                                    <span className="truncate font-semibold">{school.shortName || school.name}</span>
                                    {school.shortName && school.shortName !== school.name && (
                                        <span className="truncate text-xs text-muted-foreground">{school.name}</span>
                                    )}
                                </span>
                            </a>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>
            <SidebarContent>
                <nav aria-label={shellText.mainMenu}>
                    {menu.map((group) => (
                        <SidebarGroup key={group.label || '_'}>
                            {group.label !== '' && <SidebarGroupLabel>{group.label}</SidebarGroupLabel>}
                            <SidebarGroupContent>
                                <SidebarMenu>
                                    {group.items.map((item) => (
                                        <SidebarMenuItem key={item.url}>
                                            <SidebarMenuButton asChild isActive={item.active} tooltip={item.label}>
                                                <a href={item.url} aria-current={item.active ? 'page' : undefined}>
                                                    <Icon name={menuIcon(item.icon)} />
                                                    <span>{item.label}</span>
                                                </a>
                                            </SidebarMenuButton>
                                        </SidebarMenuItem>
                                    ))}
                                </SidebarMenu>
                            </SidebarGroupContent>
                        </SidebarGroup>
                    ))}
                </nav>
            </SidebarContent>
        </Sidebar>
    );
}
