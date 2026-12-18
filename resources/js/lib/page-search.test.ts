import { describe, expect, it } from 'vitest';

import { highlight, htmlToText, matchesAll, normalise, queryWords, searchText } from './page-search';

describe('page search', () => {
    it('normalises case, accents, punctuation and spaces', () => {
        expect(normalise('  Biaya   PENDAFTARAN?  ')).toBe('biaya pendaftaran');
        expect(normalise('Café à la crème')).toBe('cafe a la creme');
        expect(normalise('e-mail/WhatsApp')).toBe('e mail whatsapp');
        expect(normalise('İstanbul')).toBe('istanbul');
    });

    it('normalises Arabic: vowel marks, tatweel, alef forms, digits', () => {
        expect(normalise('مَدْرَسَة')).toBe(normalise('مدرسه'));
        expect(normalise('أحمد')).toBe('احمد');
        expect(normalise('إسلام آمن')).toBe('اسلام امن');
        expect(normalise('مـــدرسة')).toBe(normalise('مدرسة'));
        expect(normalise('على')).toBe('علي');
        expect(normalise('٢٠٢٧')).toBe('2027');
    });

    it('splits a query into unique words; a blank query has none', () => {
        expect(queryWords('  Biaya  seragam biaya ')).toEqual(['biaya', 'seragam']);
        expect(queryWords('"seragam"')).toEqual(['seragam']);
        expect(queryWords('   ')).toEqual([]);
        expect(queryWords('?!')).toEqual([]);
    });

    it('matches when the text holds every word, in any order', () => {
        const text = searchText('Berapa biaya pendaftaran?', '<p>Biaya <strong>seragam</strong> terpisah.</p>');

        expect(matchesAll(text, queryWords('seragam biaya'))).toBe(true);
        expect(matchesAll(text, queryWords('daftar'))).toBe(true);
        expect(matchesAll(text, queryWords('biaya buku'))).toBe(false);
        expect(matchesAll(text, [])).toBe(true);
        expect(matchesAll(searchText('الرسوم الدراسية'), queryWords('الرُّسُوم'))).toBe(true);
    });

    it('reads the visible text of server HTML', () => {
        expect(
            htmlToText(
                '<p>Isi <a href="http&#x3A;&#x2F;&#x2F;x">formulir</a>.</p>\n<ul><li>Siapkan&nbsp;berkas &amp; foto</li></ul>',
            ),
        ).toBe('Isi formulir . Siapkan berkas & foto');
        expect(htmlToText('<script>alert(1)</script><p>&lt;b&gt; &#39;a&#39; &unknown;</p>')).toBe("<b> 'a' &unknown;");
    });

    it('marks the matching parts of a title', () => {
        expect(highlight('Biaya Pendaftaran', queryWords('daftar'))).toEqual([
            { text: 'Biaya Pen', match: false },
            { text: 'daftar', match: true },
            { text: 'an', match: false },
        ]);
        expect(highlight('Café', queryWords('cafe'))).toEqual([{ text: 'Café', match: true }]);
        expect(highlight('Ada biaya? Biaya!', queryWords('biaya'))).toEqual([
            { text: 'Ada ', match: false },
            { text: 'biaya', match: true },
            { text: '? ', match: false },
            { text: 'Biaya', match: true },
            { text: '!', match: false },
        ]);
        expect(highlight('Tanpa kata', [])).toEqual([{ text: 'Tanpa kata', match: false }]);
    });

    it('keeps Arabic vowel marks inside the highlight', () => {
        const segments = highlight('عن المَدْرَسَةِ', queryWords('مدرسه'));

        expect(segments).toEqual([
            { text: 'عن ال', match: false },
            { text: 'مَدْرَسَةِ', match: true },
        ]);
        expect(segments.map((s) => s.text).join('')).toBe('عن المَدْرَسَةِ');
    });
});
