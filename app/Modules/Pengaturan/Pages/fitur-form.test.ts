import { describe, expect, it } from 'vitest';

import { initialOn, joinLabels, missingRequirements, type FeatureModule } from './fitur-form';

const module = (name: string, extra: Partial<FeatureModule> = {}): FeatureModule => ({
    name,
    label: name,
    description: '',
    icon: 'grid',
    core: false,
    enabled: true,
    requires: [],
    ...extra,
});

const modules = [
    module('Pendaftaran'),
    module('Berkas', { requires: ['Pendaftaran'] }),
    module('Situs', { requires: ['Pendaftaran'], enabled: false }),
    module('Asisten', { requires: ['Situs'] }),
    module('Pengaturan', { core: true }),
    module('Riwayat', { requires: ['Pengaturan'] }),
];

describe('Fitur rules', () => {
    it('starts with the optional modules that are on', () => {
        expect(initialOn(modules)).toEqual(['Pendaftaran', 'Berkas', 'Asisten', 'Riwayat']);
    });

    it('names the modules that must be on first, also through a chain', () => {
        const on = ['Berkas', 'Situs', 'Asisten'];

        expect(missingRequirements('Berkas', modules, on)).toEqual(['Pendaftaran']);
        expect(missingRequirements('Asisten', modules, on)).toEqual(['Situs']);
        expect(missingRequirements('Asisten', modules, [...on, 'Pendaftaran'])).toEqual([]);
        expect(missingRequirements('Riwayat', modules, [])).toEqual([]);
        expect(missingRequirements('TidakAda', modules, on)).toEqual([]);
    });

    it('survives circular requirements', () => {
        const loop = [module('A', { requires: ['B'] }), module('B', { requires: ['A'] })];

        expect(missingRequirements('A', loop, ['A', 'B'])).toEqual(['B']);
    });

    it('joins labels the Indonesian way', () => {
        expect(joinLabels(['Pendaftaran'])).toBe('Pendaftaran');
        expect(joinLabels(['A', 'B'])).toBe('A dan B');
        expect(joinLabels(['A', 'B', 'C'])).toBe('A, B, dan C');
    });
});
