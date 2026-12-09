import { describe, expect, it } from 'vitest';

import { waveProblems, waveSchema, type WaveFormValues } from './wave-rules';

const valid = (overrides: Partial<WaveFormValues> = {}): WaveFormValues => ({
    academic_year_id: '1',
    number: '1',
    name: 'Gelombang 1',
    opens_at: '2027-01-10T08:00',
    closes_at: '2027-02-10T23:59',
    announcement_at: '',
    reregistration_starts_at: '',
    reregistration_ends_at: '',
    test_schedule_pending: false,
    quota: '',
    quota_mode: 'none',
    online_quota: '',
    description: '',
    is_active: true,
    ...overrides,
});

describe('waveProblems', () => {
    it('passes a complete wave', () => {
        expect(waveProblems(valid())).toEqual({});
    });

    it('wants a number from 1 to 9', () => {
        for (const number of ['0', '10', '', 'a', '-1']) {
            expect(waveProblems(valid({ number })).number, number).toBe('waveRules.number');
        }
        expect(waveProblems(valid({ number: '9' })).number).toBeUndefined();
    });

    it('wants both times and closing after opening', () => {
        expect(waveProblems(valid({ opens_at: '', closes_at: '' }))).toMatchObject({
            opens_at: 'waveRules.time',
            closes_at: 'waveRules.time',
        });
        expect(waveProblems(valid({ closes_at: '2027-01-10T08:00' })).closes_at).toBe('waveRules.closesAfterOpens');
        expect(waveProblems(valid({ closes_at: '2027-01-09T23:00' })).closes_at).toBe('waveRules.closesAfterOpens');
    });

    it('wants the re-registration end after its start', () => {
        const wave = valid({
            reregistration_starts_at: '2027-03-10T08:00',
            reregistration_ends_at: '2027-03-01T08:00',
        });

        expect(waveProblems(wave).reregistration_ends_at).toBe('waveRules.reregistrationOrder');
        expect(waveProblems({ ...wave, reregistration_ends_at: '' })).toEqual({});
    });

    it('asks for the quota the mode needs', () => {
        expect(waveProblems(valid({ quota_mode: 'close' })).quota).toBe('waves.quotaNeeded');
        expect(waveProblems(valid({ quota_mode: 'online_limit' })).online_quota).toBe('waves.onlineQuotaNeeded');
        expect(waveProblems(valid({ quota_mode: 'close', quota: '120' }))).toEqual({});
        expect(waveProblems(valid({ quota: '0' })).quota).toBe('waves.quotaNumber');
        expect(waveProblems(valid({ quota: '100000' })).quota).toBe('waves.quotaNumber');
        expect(waveProblems(valid({ quota_mode: 'later' })).quota_mode).toBe('waveRules.quotaMode');
    });
});

describe('waveSchema', () => {
    it('puts the translated messages on the fields', () => {
        const result = waveSchema((key) => `[${key}]`).safeParse(valid({ number: '12' }));

        expect(result.success).toBe(false);
        expect(result.error?.issues[0]).toMatchObject({ path: ['number'], message: '[Pendaftaran.waveRules.number]' });
    });
});
