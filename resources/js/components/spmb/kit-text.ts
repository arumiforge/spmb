import { usePage } from '@inertiajs/react';

import { translate } from '@/lib/i18n';
import type { SharedProps, Translations } from '@/types';

/**
 * Default texts of the shared kits (DataTable, FileDrop, ConfirmDialog, form kit, folding cards, page layout,
 * stepper, timeline) in plain Indonesian.
 * A page that loads a `Kit` language file (app/Language/<locale>/Kit.php) overrides them key by key, so the
 * public pages can show the kits in English and Arabic (D-109); without it the Indonesian defaults apply.
 */
export const kitDefaults = {
    'table.search': 'Cari…',
    'table.searchLabel': 'Cari data',
    'table.filterAll': 'Semua',
    'table.clearFilters': 'Hapus filter',
    'table.perPage': 'Baris per halaman',
    'table.range': '{from}–{to} dari {total}',
    'table.loading': 'Memuat data…',
    'table.previous': 'Sebelumnya',
    'table.next': 'Berikutnya',
    'table.page': 'Halaman {page}',
    'table.pagination': 'Pindah halaman',
    'table.sortBy': 'Urutkan menurut {column}',
    'table.emptyTitle': 'Belum ada data',
    'table.emptyDescription': 'Data akan tampil di sini setelah ditambahkan.',
    'table.noMatchTitle': 'Tidak ada yang cocok',
    'table.noMatchDescription': 'Coba kata kunci lain atau hapus filter.',
    'file.choose': 'Pilih berkas',
    'file.drop': 'Seret berkas ke sini atau klik untuk memilih',
    'file.hintTypes': 'Jenis berkas: {types}.',
    'file.hintSize': 'Ukuran paling besar {size}.',
    'file.hintCount': 'Paling banyak {count} berkas.',
    'file.wrongType': 'Berkas "{name}" tidak bisa dipakai. Pilih berkas {types}.',
    'file.tooBig': 'Berkas "{name}" terlalu besar ({size}). Ukuran paling besar {max}.',
    'file.tooMany': 'Paling banyak {count} berkas. Hapus salah satu dulu jika ingin mengganti.',
    'file.remove': 'Hapus {name}',
    'file.uploading': 'Mengunggah {percent}%',
    'file.list': 'Berkas yang dipilih',
    'file.or': 'atau',
    'confirm.title': 'Lanjutkan?',
    'confirm.confirm': 'Ya, lanjutkan',
    'confirm.cancel': 'Batal',
    'confirm.failed': 'Belum berhasil. Coba lagi sebentar lagi.',
    'form.required': 'wajib diisi',
    'form.submit': 'Simpan',
    'form.saving': 'Menyimpan…',
    'form.select': 'Pilih salah satu',
    'form.fixErrors': 'Ada isian yang belum sesuai. Periksa kembali kolom yang ditandai.',
    'fold.openAll': 'Buka semua',
    'fold.closeAll': 'Tutup semua',
    'page.contents': 'Isi halaman',
    'page.sectionError': 'ada isian yang perlu diperbaiki',
    'stepper.counter': 'Langkah {current} dari {total}',
    'stepper.done': 'sudah diisi',
    'stepper.current': 'langkah sekarang',
    'stepper.upcoming': 'belum diisi',
    'stepper.error': 'ada isian yang perlu diperbaiki',
    'timeline.step': 'Langkah {number}',
} as const;

export type KitKey = keyof typeof kitDefaults;
export type KitText = (key: KitKey, replacements?: Record<string, string | number>) => string;

/** Text for a kit key: the page's `Kit` translations first, then the Indonesian default. */
export function kitText(t: Translations | undefined, key: KitKey, replacements: Record<string, string | number> = {}) {
    const full = `Kit.${key}`;
    const translated = t ? translate(t, full, replacements) : full;

    if (translated !== full) {
        return translated;
    }

    return kitDefaults[key].replace(/\{(\w+)\}/g, (match, name: string) =>
        name in replacements ? String(replacements[name]) : match,
    );
}

/** `const k = useKitText(); k('table.search')`. */
export function useKitText(): KitText {
    const { t } = usePage<SharedProps>().props;

    return (key, replacements) => kitText(t, key, replacements);
}
