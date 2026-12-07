import { usePage } from '@inertiajs/react';

import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuGroup,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Icon } from '@/icons/Icon';
import type { SharedProps } from '@/types';

import { shellText } from './text';

export function initials(name: string): string {
    const parts = name.trim().split(/\s+/).filter(Boolean);

    return ((parts[0]?.[0] ?? '') + (parts.length > 1 ? (parts[parts.length - 1]?.[0] ?? '') : '')).toUpperCase() || '?';
}

/**
 * Account menu (shadcn studio dropdown-profile). Links are plain page loads: the profile pages are still
 * PHP views, and signing out must leave the Inertia app.
 */
export function UserMenu() {
    const { auth, urls } = usePage<SharedProps>().props;
    const user = auth.user;

    if (!user) {
        return null;
    }

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button variant="ghost" className="h-10 gap-2 px-1.5 sm:px-2">
                    <Avatar className="size-8">
                        <AvatarFallback className="text-xs font-medium">{initials(user.name)}</AvatarFallback>
                    </Avatar>
                    <span className="hidden max-w-40 truncate text-sm font-medium lg:inline">{user.name}</span>
                    <Icon name="arrow-down-01-round" className="hidden size-4 text-muted-foreground lg:inline" />
                    <span className="sr-only">{shellText.userMenu}</span>
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent className="w-72" align="end">
                <DropdownMenuLabel className="flex items-center gap-3 px-3 py-2 font-normal">
                    <Avatar className="size-10">
                        <AvatarFallback>{initials(user.name)}</AvatarFallback>
                    </Avatar>
                    <div className="flex min-w-0 flex-1 flex-col">
                        <span className="truncate font-semibold text-foreground">{user.name}</span>
                        {user.roles.length > 0 && (
                            <span className="truncate text-sm text-muted-foreground">{user.roles.join(', ')}</span>
                        )}
                    </div>
                </DropdownMenuLabel>
                <DropdownMenuSeparator />
                <DropdownMenuGroup>
                    <DropdownMenuItem asChild className="gap-2 px-3 py-2">
                        <a href={urls.profile}>
                            <Icon name="user" className="size-5" />
                            {shellText.myProfile}
                        </a>
                    </DropdownMenuItem>
                    <DropdownMenuItem asChild className="gap-2 px-3 py-2">
                        <a href={urls.password}>
                            <Icon name="lock-key" className="size-5" />
                            {shellText.changePassword}
                        </a>
                    </DropdownMenuItem>
                    <DropdownMenuItem asChild className="gap-2 px-3 py-2">
                        <a href={urls.home} target="_blank" rel="noopener">
                            <Icon name="home-01" className="size-5" />
                            {shellText.viewSite}
                        </a>
                    </DropdownMenuItem>
                </DropdownMenuGroup>
                <DropdownMenuSeparator />
                <DropdownMenuItem asChild variant="destructive" className="gap-2 px-3 py-2">
                    <a href={urls.logout}>
                        <Icon name="logout-01" className="size-5" />
                        {shellText.logout}
                    </a>
                </DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
