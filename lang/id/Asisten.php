<?php

declare(strict_types=1);

/** Teks widget Tanya Asisten (R18, D-110). */
return [
    'greeting' => 'Halo! Ada yang bisa dibantu soal pendaftaran? Pilih salah satu di bawah ini, atau tulis pertanyaan Anda.',
    'choices' => [
        'howTo' => 'Cara daftar',
        'requirements' => 'Persyaratan',
        'schedule' => 'Jadwal',
        'fees' => 'Biaya',
        'feesAnswer' => 'Informasi biaya bisa berbeda setiap gelombang. Silakan tanyakan langsung ke panitia supaya jawabannya pasti.',
        'status' => 'Cek status pendaftaran',
        'contact' => 'Hubungi panitia',
    ],
    'answers' => [
        'none' => 'Maaf, jawabannya belum ada di sini. Silakan tanya panitia, mereka siap membantu.',
        'limitVisitor' => 'Jatah jawaban otomatis Anda hari ini sudah habis. Anda masih bisa memakai pilihan cepat dan mencari di Tanya Jawab, atau tanya panitia.',
        'limitSchool' => 'Jawaban otomatis untuk hari ini sudah habis. Anda masih bisa memakai pilihan cepat dan mencari di Tanya Jawab, atau tanya panitia.',
        'error' => 'Maaf, jawaban otomatis sedang tidak bisa dipakai. Silakan coba lagi nanti atau tanya panitia.',
    ],
    'widget' => [
        'title' => 'Tanya Asisten',
        'close' => 'Tutup Tanya Asisten',
        'openFailed' => 'Tanya Asisten belum bisa dibuka. Periksa sambungan internet Anda, lalu coba lagi.',
        'automatic' => 'Dijawab otomatis',
        'notice' => 'Asisten ini menjawab otomatis dan bisa keliru. Jangan tulis NIK, nomor KK, nomor telepon, atau data pribadi lain.',
        'choicesTitle' => 'Pilihan cepat',
        'inputLabel' => 'Tulis pertanyaan Anda',
        'placeholder' => 'Contoh: apa syaratnya?',
        'send' => 'Kirim',
        'sending' => 'Sedang mencari jawaban…',
        'charsLeft' => 'Sisa {count} huruf.',
        'you' => 'Anda',
        'assistant' => 'Asisten',
        'source' => 'Dari Tanya Jawab:',
        'openSource' => 'Buka di halaman Tanya Jawab',
        'related' => 'Pertanyaan yang mirip',
        'askAi' => 'Bukan jawaban ini? Tanya AI',
        'aiLabel' => 'Dijawab oleh AI. Untuk hal penting, pastikan lagi ke panitia.',
        'whatsapp' => 'Tanya panitia lewat WhatsApp',
        'newTab' => '(terbuka di tab baru)',
        'masked' => 'Nomor panjang dan alamat email disembunyikan demi keamanan Anda.',
        'tooFast' => 'Pertanyaan terlalu cepat. Tunggu sebentar, lalu coba lagi.',
        'tooShort' => 'Tulis pertanyaan Anda dulu, lalu kirim.',
        'tooLong' => 'Pertanyaan terlalu panjang. Tulis lebih singkat, paling banyak {max} huruf.',
        'failed' => 'Jawaban belum bisa dimuat. Periksa sambungan internet Anda, lalu coba lagi.',
        'off' => 'Tanya Asisten sedang tidak bisa dipakai. Silakan tanya panitia.',
        'retry' => 'Coba lagi',
        'clear' => 'Hapus percakapan',
    ],
];
