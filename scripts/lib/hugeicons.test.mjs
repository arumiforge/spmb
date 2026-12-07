import { mkdirSync, mkdtempSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';

import { describe, expect, it } from 'vitest';

import { compile, normalizeEntry, svgToJsx } from './hugeicons.mjs';

const svg = (inner) => `<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">\n${inner}\n</svg>`;

function fixture() {
    const dir = mkdtempSync(join(tmpdir(), 'hugeicons-'));
    const add = (style, category, name, inner) => {
        mkdirSync(join(dir, style, category), { recursive: true });
        writeFileSync(join(dir, style, category, `${name}.svg`), svg(inner));
    };
    add('Rounded/Stroke', 'Check', 'tick-02', '<path d="M5 14L8.5 17.5L19 6.5" stroke="#141B34" stroke-width="1.5"/>');
    add('Rounded/Stroke', 'Math', 'calculator', '<path d="M1 1" stroke="#141B34"/>');
    add('Rounded/Stroke', 'Finance', 'calculator', '<path d="M2 2" stroke="#141B34"/>');
    add('Rounded/Bulk', 'Check', 'tick-02', '<path opacity="0.4" d="M1 1" fill="#141B34"/>');
    return dir;
}

describe('hugeicons compiler', () => {
    it('normalises entries and keys', () => {
        expect(normalizeEntry('tick-02').key).toBe('tick-02');
        expect(normalizeEntry({ name: 'tick-02', style: 'rounded-bulk' }).key).toBe('tick-02:rounded-bulk');
        expect(normalizeEntry({ name: 'user-add--01', as: 'user-add-01' }).key).toBe('user-add-01');
        expect(() => normalizeEntry({ name: 'x', style: 'flat' })).toThrow(/Unknown Hugeicons style/);
    });

    it('converts colours, attributes and ids', () => {
        const { viewBox, jsx } = svgToJsx(
            svg('<defs><clipPath id="c"><rect/></clipPath></defs><g clip-path="url(#c)"><path fill-rule="evenodd" fill="#141B34"/></g>'),
            'hi-x',
        );
        expect(viewBox).toBe('0 0 24 24');
        expect(jsx).toContain('id="hi-x-c"');
        expect(jsx).toContain('clipPath="url(#hi-x-c)"');
        expect(jsx).toContain('fillRule="evenodd" fill="currentColor"');
    });

    it('compiles a sorted map and reports unknown or ambiguous names', () => {
        const dir = fixture();
        const out = compile(['tick-02', { name: 'tick-02', style: 'rounded-bulk' }, { name: 'calculator', category: 'Math' }], dir);
        expect(out).toMatch(/'calculator': \{[^\n]*M1 1/);
        expect(out.indexOf("'calculator'")).toBeLessThan(out.indexOf("'tick-02'"));
        expect(out).toContain("'tick-02:rounded-bulk'");
        expect(out).toContain('strokeWidth="1.5"');
        expect(() => compile(['calculator', 'nope'], dir)).toThrow(/calculator \(rounded-stroke\) is in .*add "category".*nope \(rounded-stroke\) not found/);
    });
});
