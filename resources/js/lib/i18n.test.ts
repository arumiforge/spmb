import { describe, expect, it } from 'vitest';

import { hasTranslation, makeT, translate } from './i18n';

const t = { App: { dashboard: 'Dasbor', greet: 'Halo, {name}!', count: '{0} dari {1}', nested: { deep: 'Dalam' } } };

describe('translate', () => {
    it('reads dotted keys', () => {
        expect(translate(t, 'App.dashboard')).toBe('Dasbor');
        expect(translate(t, 'App.nested.deep')).toBe('Dalam');
    });

    it('fills named and numbered placeholders', () => {
        expect(translate(t, 'App.greet', { name: 'Ali' })).toBe('Halo, Ali!');
        expect(translate(t, 'App.count', [3, 10])).toBe('3 dari 10');
    });

    it('keeps unknown placeholders and returns the key when missing', () => {
        expect(translate(t, 'App.greet')).toBe('Halo, {name}!');
        expect(translate(t, 'App.missing')).toBe('App.missing');
        expect(translate(t, 'App.nested')).toBe('App.nested');
        expect(translate(t, 'App.dashboard.more')).toBe('App.dashboard.more');
    });
});

describe('hasTranslation / makeT', () => {
    it('tells texts from groups and gaps', () => {
        expect(hasTranslation(t, 'App.dashboard')).toBe(true);
        expect(hasTranslation(t, 'App.nested')).toBe(false);
        expect(hasTranslation(t, 'App.missing')).toBe(false);
    });

    it('binds both to one set of translations', () => {
        const bound = makeT(t);

        expect(bound('App.greet', { name: 'Ali' })).toBe('Halo, Ali!');
        expect(bound.has('App.dashboard')).toBe(true);
        expect(bound.has('Error.404.title')).toBe(false);
        expect(bound.or('App.dashboard', 'Cadangan')).toBe('Dasbor');
        expect(bound.or('App.missing', 'Halo, {name}', { name: 'Budi' })).toBe('Halo, Budi');
    });
});
