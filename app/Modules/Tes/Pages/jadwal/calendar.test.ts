import { describe, expect, it } from 'vitest';

import { addSessionUrl, dayLabel, daysInRange, monthGrid, monthUrl, sessionsOnDateUrl } from './calendar';

describe('monthGrid', () => {
    it('covers June 2027 in whole weeks from Monday to Sunday', () => {
        const weeks = monthGrid('2027-06');

        // 1 June 2027 is a Tuesday, 30 June a Wednesday.
        expect(weeks).toHaveLength(5);
        expect(weeks.every((week) => week.length === 7)).toBe(true);
        expect(weeks[0]?.[0]).toEqual({ date: '2027-05-31', day: 31, inMonth: false });
        expect(weeks[0]?.[1]).toEqual({ date: '2027-06-01', day: 1, inMonth: true });
        expect(weeks[4]?.[6]).toEqual({ date: '2027-07-04', day: 4, inMonth: false });
        expect(weeks.flat().filter((day) => day.inMonth)).toHaveLength(30);
    });

    it('starts on the first when the month begins on a Monday and handles leap years', () => {
        expect(monthGrid('2027-02')[0]?.[0]).toEqual({ date: '2027-02-01', day: 1, inMonth: true });
        expect(monthGrid('2027-02')).toHaveLength(4);
        expect(
            monthGrid('2028-02')
                .flat()
                .filter((day) => day.inMonth),
        ).toHaveLength(29);
    });

    it('gives six weeks when the month needs them', () => {
        // 1 August 2027 is a Sunday.
        const weeks = monthGrid('2027-08');
        expect(weeks).toHaveLength(6);
        expect(weeks[0]?.[6]).toEqual({ date: '2027-08-01', day: 1, inMonth: true });
    });

    it('gives no weeks for an invalid month', () => {
        expect(monthGrid('2027-13')).toEqual([]);
        expect(monthGrid('bukan')).toEqual([]);
    });
});

describe('dates and addresses', () => {
    it('counts the days of a range', () => {
        expect(daysInRange('2027-06-28', '2027-07-02')).toBe(5);
        expect(daysInRange('2027-06-28', '2027-06-28')).toBe(1);
        expect(daysInRange('2027-06-28', '2027-06-27')).toBe(0);
        expect(daysInRange('', '2027-06-27')).toBe(0);
    });

    it('writes the day in Indonesian', () => {
        expect(dayLabel('2027-06-12')).toBe('Sabtu, 12 Juni 2027');
    });

    it('builds the links of the calendar', () => {
        expect(monthUrl('/admin/tes/kalender', '2027-06')).toBe('/admin/tes/kalender?bulan=2027-06');
        expect(sessionsOnDateUrl('/admin/tes/sesi', '2027-06-12')).toBe(
            '/admin/tes/sesi?filter%5Btanggal%5D=2027-06-12',
        );
        expect(addSessionUrl('/admin/tes/sesi/tambah', '2027-06-12')).toBe('/admin/tes/sesi/tambah?tanggal=2027-06-12');
    });
});
