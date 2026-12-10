import { vi } from 'vitest';

import type { AsistenWidget } from '../types';

/** Widget props as PublicProps::asisten() sends them (Indonesian texts). */
export function asistenProps(overrides: Partial<AsistenWidget> = {}): AsistenWidget {
    return {
        startUrl: '/asisten/mulai',
        askUrl: '/asisten/tanya',
        storageKey: 'spmb-asisten-id',
        greeting: 'Halo! Saya bisa membantu Anda mencari informasi pendaftaran di SMP Contoh.',
        picture: null,
        whatsappUrl: 'https://wa.me/6281234567890',
        maxLength: 300,
        choices: [
            { position: 1, kind: 'link', label: 'Cara daftar', url: '/asisten/buka/1', external: false },
            { position: 4, kind: 'answer', label: 'Biaya', url: null, external: false },
            { position: 5, kind: 'whatsapp', label: 'Hubungi panitia', url: '/asisten/buka/5', external: true },
        ],
        texts: {
            launcher: 'Tanya asisten',
            title: 'Tanya Asisten',
            subtitle: 'Asisten otomatis',
            notice: 'Saya menjawab secara otomatis. Jangan tulis NIK, nomor KK, atau data pribadi lain di sini.',
            askOnWhatsapp: 'Tanya panitia lewat WhatsApp',
            close: 'Tutup',
            restart: 'Mulai dari awal',
            restarted: 'Percakapan dimulai dari awal.',
            conversation: 'Percakapan dengan asisten',
            quickChoices: 'Pilihan cepat',
            inputLabel: 'Tulis pertanyaan Anda',
            placeholder: 'Misalnya: kapan pendaftaran dibuka?',
            send: 'Kirim',
            loading: 'Asisten sedang mencari jawaban…',
            you: 'Anda',
            assistant: 'Asisten',
            autoAnswer: 'Jawaban otomatis',
            fromQa: 'Dari halaman Tanya Jawab',
            notThis: 'Bukan ini? Tanya asisten',
            related: 'Pertanyaan lain yang mirip',
            retry: 'Coba lagi',
            charsLeft: 'Sisa {0} huruf',
            maskedNote: 'Nomor panjang atau alamat email yang Anda tulis kami sembunyikan dan tidak kami simpan.',
            errNetworkVisitor: 'Pesan belum terkirim. Periksa koneksi internet Anda, lalu coba lagi.',
            continueWhatsapp: 'Lanjut lewat WhatsApp',
            opensNewTab: '(terbuka di tab baru)',
        },
        ...overrides,
    };
}

export const csrf = (hash = 'token-1') => ({ name: 'csrf_test_name', header: 'X-CSRF-TOKEN', hash });

export function json(data: unknown, status = 200): Response {
    return new Response(JSON.stringify(data), { status, headers: { 'Content-Type': 'application/json' } });
}

type Reply = Response | Error | ((body: URLSearchParams) => Response | Error);

/**
 * A fetch double: GET asisten/mulai gives a token; each POST takes the next reply (an Error rejects).
 * `posts` keeps the form bodies the widget sent.
 */
export function mockFetch(...replies: Reply[]) {
    const posts: URLSearchParams[] = [];
    const fetchMock = vi.fn(async (_url: string, init?: RequestInit) => {
        if (!init?.method || init.method === 'GET') {
            return json({ ok: true, csrf: csrf() });
        }

        const body = init.body as URLSearchParams;
        posts.push(body);
        const next = replies.shift() ?? json({ ok: true, type: 'reset', csrf: csrf('token-n') });
        const reply = typeof next === 'function' ? next(body) : next;

        if (reply instanceof Error) {
            throw reply;
        }

        return reply;
    });
    vi.stubGlobal('fetch', fetchMock);

    return { fetchMock, posts };
}

/** matchMedia for a phone (false) or a screen from 40rem (true). */
export function setWide(wide: boolean): void {
    Object.defineProperty(window, 'matchMedia', {
        configurable: true,
        value: () => ({ matches: wide, addEventListener() {}, removeEventListener() {} }),
    });
}
