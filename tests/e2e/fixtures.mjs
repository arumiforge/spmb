// Test files for the upload steps: a small real JPEG (48 × 64, made with GD) and a minimal valid PDF, written to a
// temporary folder for each run. The server checks the real file type (finfo) and decodes images, so both must be
// genuine files, not renamed text.
import { mkdtempSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';

const PHOTO_JPEG_BASE64 =
    '/9j/4AAQSkZJRgABAQEAYABgAAD//gA7Q1JFQVRPUjogZ2QtanBlZyB2MS4wICh1c2luZyBJSkcgSlBFRyB2ODApLCBxdWFsaXR5ID0gNzAK/9sA' +
    'QwAKBwcIBwYKCAgICwoKCw4YEA4NDQ4dFRYRGCMfJSQiHyIhJis3LyYpNCkhIjBBMTQ5Oz4+PiUuRElDPEg3PT47/9sAQwEKCwsODQ4cEBAcOygi' +
    'KDs7Ozs7Ozs7Ozs7Ozs7Ozs7Ozs7Ozs7Ozs7Ozs7Ozs7Ozs7Ozs7Ozs7Ozs7Ozs7Ozs7/8AAEQgAQAAwAwEiAAIRAQMRAf/EAB8AAAEFAQEBAQEB' +
    'AAAAAAAAAAABAgMEBQYHCAkKC//EALUQAAIBAwMCBAMFBQQEAAABfQECAwAEEQUSITFBBhNRYQcicRQygZGhCCNCscEVUtHwJDNicoIJChYXGBka' +
    'JSYnKCkqNDU2Nzg5OkNERUZHSElKU1RVVldYWVpjZGVmZ2hpanN0dXZ3eHl6g4SFhoeIiYqSk5SVlpeYmZqio6Slpqeoqaqys7S1tre4ubrCw8TF' +
    'xsfIycrS09TV1tfY2drh4uPk5ebn6Onq8fLz9PX29/j5+v/EAB8BAAMBAQEBAQEBAQEAAAAAAAABAgMEBQYHCAkKC//EALURAAIBAgQEAwQHBQQE' +
    'AAECdwABAgMRBAUhMQYSQVEHYXETIjKBCBRCkaGxwQkjM1LwFWJy0QoWJDThJfEXGBkaJicoKSo1Njc4OTpDREVGR0hJSlNUVVZXWFlaY2RlZmdo' +
    'aWpzdHV2d3h5eoKDhIWGh4iJipKTlJWWl5iZmqKjpKWmp6ipqrKztLW2t7i5usLDxMXGx8jJytLT1NXW19jZ2uLj5OXm5+jp6vLz9PX29/j5+v/a' +
    'AAwDAQACEQMRAD8A9GooorqOUKK5PVvHEdtPJb6fCk5Xjz2b5M55wB1Hvkfl1h0/x4zSpHqNqiqzYMsROEH+6c559/w9cvbQva5v7Cpa9jsqKRHS' +
    'RFkjYOjAFWU5BHqKWtTAK5bxxqklrZxWMEm1rjJk2tzsHGMehJ/8dI9a6muE8fQyLqttOV/dvBsU56kMSf8A0IfnWNdtQdjfDpOornLUUUV5p6p1' +
    '/gXVJBPJpksmYypeEM33SDyAPfOfwPqa7WvN/BsMkviSB0XKxK7uc9BtI/mRXpFejh23DU8zEpKpoFZfiDRU1uw8oMI5ozuicjv6Hvg+3oOuMVqV' +
    'hf8ACbeHf+gj/wCQZP8A4mtZcrVpHOp8jvc88ubaazuHt7iMxyxnDKe1MRHkdY41LuxAVVGST6Cu7vfEPg7UQRdzRykgDcbeQMADnAYLkfnTLLW/' +
    'BWnENayRo4JIcwSMwyMcMQSK4vYK/wAWh2/XYW8y74X8PnR7dprjBupgNwGD5Y/ug/z7cD0yd6sL/hNvDv8A0Ef/ACDJ/wDE1tQTx3NvHcQtujlQ' +
    'OjYxkEZB5rtgopWiccp87u2Prwqvda8KrKt0Oer0CiiisDEK9n0L/kX9O/69Iv8A0AV4xXs+hf8AIv6d/wBekX/oArajuzWluz//2Q==';

/** A one-page PDF with a line of text and a correct cross-reference table. */
export function minimalPdf(text = 'Surat keterangan uji coba') {
    const safe = text.replace(/[\\()]/g, '');
    const stream = `BT /F1 18 Tf 72 720 Td (${safe}) Tj ET`;
    const objects = [
        '<< /Type /Catalog /Pages 2 0 R >>',
        '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
        '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 5 0 R >> >> /Contents 4 0 R >>',
        `<< /Length ${stream.length} >>\nstream\n${stream}\nendstream`,
        '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
    ];
    let pdf = '%PDF-1.4\n';
    const offsets = [];

    objects.forEach((body, index) => {
        offsets.push(pdf.length);
        pdf += `${index + 1} 0 obj\n${body}\nendobj\n`;
    });

    const xref = pdf.length;
    pdf += `xref\n0 ${objects.length + 1}\n0000000000 65535 f \n`;
    pdf += offsets.map((offset) => `${String(offset).padStart(10, '0')} 00000 n \n`).join('');
    pdf += `trailer\n<< /Size ${objects.length + 1} /Root 1 0 R >>\nstartxref\n${xref}\n%%EOF\n`;

    return Buffer.from(pdf, 'latin1');
}

/**
 * Writes the test files into a new temporary folder.
 *
 * @returns {{ dir: string, photo: string, letter: string }}
 */
export function writeFixtures() {
    const dir = mkdtempSync(join(tmpdir(), 'spmb-e2e-'));
    const photo = join(dir, 'foto-calon-murid.jpg');
    const letter = join(dir, 'surat-keterangan.pdf');

    writeFileSync(photo, Buffer.from(PHOTO_JPEG_BASE64, 'base64'));
    writeFileSync(letter, minimalPdf());

    return { dir, photo, letter };
}

/**
 * Demo accounts made by `php spark spmb:install --demo` (DemoUserSeeder, default password Demo-SPMB-2027). Another
 * install can name its own with E2E_ADMIN / E2E_ADMIN_PASSWORD (Admin Sekolah) and E2E_STAFF / E2E_STAFF_PASSWORD
 * (Panitia).
 */
export const DEMO_ADMIN = {
    login: process.env.E2E_ADMIN ?? 'admin',
    password: process.env.E2E_ADMIN_PASSWORD ?? 'Demo-SPMB-2027',
};

export const DEMO_STAFF = {
    login: process.env.E2E_STAFF ?? 'panitia',
    password: process.env.E2E_STAFF_PASSWORD ?? 'Demo-SPMB-2027',
};
