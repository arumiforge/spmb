import { describe, expect, it } from 'vitest';

import { icons } from '@/icons/icons.generated';

import { FALLBACK_MENU_ICON, MENU_ICONS, menuIcon } from './menu-icons';

describe('menuIcon', () => {
    it('maps the Lucide names of the module menus to Hugeicons', () => {
        expect(menuIcon('users')).toBe('user-group');
        expect(menuIcon('cog')).toBe('setting-01');
        expect(menuIcon('message-circle-question-mark')).toBe('message-question');
        expect(menuIcon('server')).toBe('computer');
    });

    it('falls back for unknown or missing names', () => {
        expect(menuIcon('not-an-icon')).toBe(FALLBACK_MENU_ICON);
        expect(menuIcon(null)).toBe(FALLBACK_MENU_ICON);
        expect(menuIcon(undefined)).toBe(FALLBACK_MENU_ICON);
    });

    it('only points at icons that exist in the generated set', () => {
        for (const name of [...Object.values(MENU_ICONS), FALLBACK_MENU_ICON]) {
            expect(icons).toHaveProperty([name]);
        }
    });
});
