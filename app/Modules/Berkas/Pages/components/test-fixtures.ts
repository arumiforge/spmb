import type { AdminDocument } from '../../../Pendaftaran/Pages/Admin/types';

/** AdminDocument rows for the Vitest tests of the Berkas pages. */
export const fotoDoc: AdminDocument = {
    key: '3',
    id: 11,
    type: {
        id: 3,
        code: 'foto',
        name: 'Pas Foto',
        kind: 'upload',
        required: true,
        accept: 'image/*,.jpg,.png',
        formats: 'JPG atau PNG',
        maxBytes: 2 * 1024 * 1024,
        maxLabel: '2 MB',
    },
    due: 'registration',
    status: 'diunggah',
    statusLabel: 'Menunggu diperiksa',
    acceptedBefore: false,
    file: {
        name: 'foto-saya.jpg',
        mime: 'image/jpeg',
        size: '240 KB',
        uploadedAt: '5 Januari 2027, 08.15 WIB',
        uploadedBy: null,
        url: '/admin/berkas/11/lihat',
        isImage: true,
        isPdf: false,
    },
    versions: 2,
    note: null,
    verifiedBy: null,
    verifiedAt: null,
    receivedAt: null,
    receivedBy: null,
    receiptNote: null,
    links: {
        review: '/admin/berkas/11/periksa',
        receive: null,
        upload: '/admin/pendaftar/7/berkas/3/unggah',
    },
};

export const kkDoc: AdminDocument = {
    ...fotoDoc,
    key: '1',
    id: null,
    type: { ...fotoDoc.type, id: 1, code: 'kk', name: 'Kartu Keluarga', kind: 'paper', accept: '', formats: '' },
    due: 'reregistration',
    status: 'belum',
    statusLabel: 'Belum diserahkan',
    file: null,
    versions: 0,
    links: { review: null, receive: '/admin/pendaftar/7/berkas/1/terima', upload: null },
};

export const aktaDoc: AdminDocument = {
    ...kkDoc,
    key: '2',
    id: 12,
    type: { ...kkDoc.type, id: 2, code: 'akta', name: 'Akta Kelahiran' },
    status: 'diterima',
    statusLabel: 'Diterima',
    receivedAt: '4 Januari 2027',
    receivedBy: 'Bu Sari',
    receiptNote: 'Fotokopi',
    links: { review: null, receive: null, upload: null },
};
