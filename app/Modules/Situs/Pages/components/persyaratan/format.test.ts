import { describe, expect, it } from 'vitest';

import { fileFormats, fileSize } from './format';

describe('persyaratan format', () => {
    it('writes size limits in KB below 1 MB and in MB above, in the visitor number format', () => {
        expect(fileSize(512, 'id')).toEqual({ unit: 'kb', size: '512' });
        expect(fileSize(2048, 'id')).toEqual({ unit: 'mb', size: '2' });
        expect(fileSize(1536, 'id')).toEqual({ unit: 'mb', size: '1,5' });
        expect(fileSize(1536, 'en')).toEqual({ unit: 'mb', size: '1.5' });
    });

    it('lists file types in capitals', () => {
        expect(fileFormats(['jpg', 'pdf'])).toBe('JPG, PDF');
    });
});
