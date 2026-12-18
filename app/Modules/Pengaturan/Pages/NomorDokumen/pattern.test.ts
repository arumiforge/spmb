import { describe, expect, it } from 'vitest';

import { insertAt, previewPattern } from './pattern';

const example = { year: 2031, wave: 1, class: 1, counter: 1 };

describe('previewPattern', () => {
    it('fills the codes like the server does', () => {
        expect(previewPattern('PMB-{YEAR}-{0000}', example)).toBe('PMB-2031-0001');
        expect(previewPattern('{YY}{G}{K}{NNN}', example)).toBe('3111001');
    });

    it('keeps unknown codes and stray brackets as written', () => {
        expect(previewPattern('A{X}-{00', example)).toBe('A{X}-{00');
        expect(previewPattern('}{YEAR}', example)).toBe('}2031');
    });
});

describe('insertAt', () => {
    it('replaces the selection and puts the caret after the code', () => {
        expect(insertAt('PMB--', '{YEAR}', 4, 4)).toEqual({ value: 'PMB-{YEAR}-', caret: 10 });
        expect(insertAt('PMB-XX', '{G}', 4, 6)).toEqual({ value: 'PMB-{G}', caret: 7 });
    });
});
