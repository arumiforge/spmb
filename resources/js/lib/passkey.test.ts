import { describe, expect, it } from 'vitest';

import { base64urlToBuffer, bufferToBase64url, creationOptions, requestOptions } from './passkey';

describe('passkey helpers', () => {
    it('round-trips bytes through base64url without padding', () => {
        const bytes = new Uint8Array([0, 251, 255, 62, 63, 1]);
        const text = bufferToBase64url(bytes);

        expect(text).toBe('APv_Pj8B');
        expect(new Uint8Array(base64urlToBuffer(text))).toEqual(bytes);
    });

    it('turns the server options into buffers for the browser', () => {
        const request = requestOptions({
            challenge: 'AQID',
            rpId: 'a.test',
            userVerification: 'required',
            allowCredentials: [{ type: 'public-key', id: 'BAUG' }],
        });

        expect(new Uint8Array(request.challenge as ArrayBuffer)).toEqual(new Uint8Array([1, 2, 3]));
        expect(request.rpId).toBe('a.test');
        expect(new Uint8Array(request.allowCredentials?.[0]?.id as ArrayBuffer)).toEqual(new Uint8Array([4, 5, 6]));

        const creation = creationOptions({
            challenge: 'AQID',
            rp: { id: 'a.test', name: 'Sekolah' },
            user: { id: 'BwgJ', name: 'ani', displayName: 'Ani' },
            pubKeyCredParams: [],
            excludeCredentials: [],
        });

        expect(new Uint8Array(creation.user.id as ArrayBuffer)).toEqual(new Uint8Array([7, 8, 9]));
        expect(creation.excludeCredentials).toEqual([]);
    });
});
