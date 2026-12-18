// Authenticator codes (RFC 6238, SHA-1, 6 digits, 30 s) computed in the spec from the key the page shows, so the
// two-step specs need no phone.
import { createHmac } from 'node:crypto';

const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

function base32Decode(secret: string): Buffer {
    const clean = secret.replace(/[\s=]/g, '').toUpperCase();
    let bits = '';

    for (const char of clean) {
        const value = ALPHABET.indexOf(char);

        if (value < 0) {
            throw new Error(`Not a base32 key: ${secret}`);
        }

        bits += value.toString(2).padStart(5, '0');
    }

    const bytes: number[] = [];

    for (let index = 0; index + 8 <= bits.length; index += 8) {
        bytes.push(parseInt(bits.slice(index, index + 8), 2));
    }

    return Buffer.from(bytes);
}

/** The code for the 30-second window `step` windows away from now. */
export function totp(secret: string, step = 0, now = Date.now()): string {
    const counter = Math.floor(now / 1000 / 30) + step;
    const message = Buffer.alloc(8);
    message.writeBigUInt64BE(BigInt(counter));

    const hash = createHmac('sha1', base32Decode(secret)).update(message).digest();
    const offset = (hash[hash.length - 1] ?? 0) & 0x0f;
    const binary = hash.readUInt32BE(offset) & 0x7fffffff;

    return String(binary % 1_000_000).padStart(6, '0');
}

/** A random base32 key for an account created with two-step verification already on. */
export function randomSecret(length = 32): string {
    let secret = '';

    for (let index = 0; index < length; index++) {
        secret += ALPHABET[Math.floor(Math.random() * ALPHABET.length)];
    }

    return secret;
}
