/*
 * Entry of the browser PDF engine page (App\Pdf\Drivers\BrowserDriver, D-195). The page carries one JSON payload
 * in <script type="application/json" id="spmb-pdf">: {filename, options, html, fonts}. This entry renders the PDF
 * on the viewer's device and starts the download; the status line tells the viewer what happens.
 */
import htmlToPdfmake from 'html-to-pdfmake';
import pdfMake from 'pdfmake/build/pdfmake';

import { createPdf } from './render.js';

const MESSAGES = {
    working: 'Menyiapkan PDF…',
    done: 'PDF sudah diunduh. Belum muncul? Tekan Unduh lagi.',
    failed: 'PDF tidak bisa dibuat di perangkat ini. Muat ulang halaman ini, atau buka dengan peramban lain yang terbaru.',
    retry: 'Unduh lagi',
};

function status(text, state) {
    const element = document.getElementById('spmb-pdf-status');

    if (element) {
        element.textContent = text;
        element.dataset.state = state;
    }
}

function retryButton(onClick) {
    const holder = document.getElementById('spmb-pdf-actions');

    if (!holder || holder.querySelector('button')) {
        return;
    }

    const button = document.createElement('button');
    button.type = 'button';
    button.textContent = MESSAGES.retry;
    button.addEventListener('click', onClick);
    holder.append(button);
}

async function start() {
    const marker = document.getElementById('spmb-pdf');

    if (!marker) {
        return;
    }

    status(MESSAGES.working, 'working');

    try {
        const payload = JSON.parse(marker.textContent ?? '{}');
        const pdf = createPdf(pdfMake, htmlToPdfmake, payload.html, payload.options, payload.fonts, window);
        const download = () => pdf.download(payload.filename);

        await download();
        status(MESSAGES.done, 'done');
        retryButton(() => {
            download().catch(() => status(MESSAGES.failed, 'failed'));
        });
    } catch (error) {
        status(MESSAGES.failed, 'failed');
        console.error('PDF engine (browser) failed.', error);
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', start, { once: true });
} else {
    start();
}
