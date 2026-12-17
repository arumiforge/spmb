// Reads the QR code of a registration card PDF (Kartu, CardPdf): the code is drawn as filled rectangles (one per run
// of dark modules) in a square at x 155 mm, y 87 mm, 36 mm wide. This rebuilds the module grid from the PDF drawing
// commands and decodes it with the jsQR decoder that the qr-scanner package (already a dependency of the camera
// scanner) ships inside its worker, run in a Node vm instead of a browser worker. Returns the card address
// (…/kartu/<token>) so an end-to-end test can type what a USB scanner would.
import { readFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import { runInNewContext } from 'node:vm';
import { inflateSync } from 'node:zlib';

const MM = 72 / 25.4;
const PAGE_HEIGHT = 297;
const AREA = { x: 155, y: 87, size: 36 };

/** The uncompressed content streams of a PDF made by FPDF (page drawing and text). */
export function contentStreams(pdf) {
    const text = pdf.toString('latin1');
    const streams = [];
    const pattern = /<<([^>]*?)>>\s*stream\r?\n/g;
    let match;

    while ((match = pattern.exec(text)) !== null) {
        const start = match.index + match[0].length;
        const end = text.indexOf('endstream', start);
        const raw = pdf.subarray(start, end);

        if (/\/FlateDecode/.test(match[1])) {
            try {
                streams.push(inflateSync(raw).toString('latin1'));
            } catch {
                // An image stream or a broken one: not the page drawing.
            }
        } else {
            streams.push(raw.toString('latin1'));
        }
    }

    return streams;
}

/** Dark-module grid (true = dark) from the filled rectangles inside the QR area. */
function moduleGrid(pdf) {
    const rects = [];
    const pattern = /(-?[\d.]+) (-?[\d.]+) (-?[\d.]+) (-?[\d.]+) re f\b/g;

    for (const stream of contentStreams(pdf)) {
        let match;

        while ((match = pattern.exec(stream)) !== null) {
            const [x, top, width, height] = match.slice(1, 5).map(Number);
            const rect = { x: x / MM, y: PAGE_HEIGHT - top / MM, width: width / MM, height: -height / MM };

            if (rect.x >= AREA.x - 0.1 && rect.x < AREA.x + AREA.size && rect.y >= AREA.y - 0.1 && rect.y < AREA.y + AREA.size) {
                rects.push(rect);
            }
        }
    }

    if (rects.length === 0) {
        throw new Error('no QR rectangles found in the card PDF');
    }

    // The smallest height is one module (each rectangle is one row tall, plus 0.01 mm).
    const module = Math.min(...rects.map((rect) => rect.height)) - 0.01;
    const count = Math.round(AREA.size / module);
    const grid = Array.from({ length: count }, () => new Array(count).fill(false));

    for (const rect of rects) {
        const row = Math.round((rect.y - AREA.y) / module);
        const first = Math.round((rect.x - AREA.x) / module);
        const span = Math.round((rect.width - 0.01) / module);

        for (let col = first; col < first + span; col++) {
            grid[row][col] = true;
        }
    }

    return grid;
}

/** The jsQR decode function from qr-scanner's worker source. */
function decoder() {
    const require = createRequire(import.meta.url);
    const file = require.resolve('qr-scanner/qr-scanner-worker.min.js', { paths: [process.cwd()] });
    const source = readFileSync(file, 'utf8');
    // The worker source is a template literal: evaluate it to undo its escapes.
    const literal = source.slice(source.indexOf('[`') + 1, source.lastIndexOf('`]') + 1);
    const body = runInNewContext(literal);
    const sandbox = { self: {}, Uint8ClampedArray, Math, Array, Error, Object, Number };
    runInNewContext(body, sandbox);

    return (rgba, width, height) =>
        new Promise((resolve) => {
            sandbox.self.postMessage = (message) => resolve(message.data);
            sandbox.self.onmessage({ data: { id: 1, type: 'decode', data: { data: rgba, width, height } } });
        });
}

/** Decodes the QR of a card PDF (a Buffer) and returns its text (the card address). */
export async function readCardQr(pdf) {
    const grid = moduleGrid(pdf);
    const scale = 6;
    const quiet = 4;
    const size = (grid.length + quiet * 2) * scale;
    const rgba = new Uint8ClampedArray(size * size * 4).fill(255);

    grid.forEach((cells, row) =>
        cells.forEach((dark, col) => {
            if (!dark) {
                return;
            }

            for (let dy = 0; dy < scale; dy++) {
                for (let dx = 0; dx < scale; dx++) {
                    const offset = (((row + quiet) * scale + dy) * size + (col + quiet) * scale + dx) * 4;
                    rgba[offset] = rgba[offset + 1] = rgba[offset + 2] = 0;
                }
            }
        }),
    );

    const text = await decoder()(rgba, size, size);

    if (!text) {
        throw new Error('the card QR could not be decoded');
    }

    return text;
}
