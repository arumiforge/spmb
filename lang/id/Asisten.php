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
        'open' => 'Buka Tanya Asisten',
        'close' => 'Tutup Tanya Asisten',
        'automatic' => 'Dijawab otomatis',
        'notice' => 'Jawaban dibuat otomatis dan bisa keliru. Jangan tulis NIK, nomor KK, nomor telepon, atau data pribadi lain.',
        'choicesTitle' => 'Pilihan cepat',
        'showChoices' => 'Tampilkan pilihan cepat',
        'inputLabel' => 'Tulis pertanyaan Anda',
        'placeholder' => 'Contoh: apa saja syarat mendaftar?',
        'send' => 'Kirim',
        'sending' => 'Sedang mencari jawaban…',
        'you' => 'Anda',
        'assistant' => 'Asisten',
        'source' => 'Dari Tanya Jawab:',
        'openSource' => 'Buka di halaman Tanya Jawab',
        'related' => 'Pertanyaan yang mirip',
        'askAi' => 'Bukan ini? Minta jawaban lain',
        'aiLabel' => 'Jawaban AI. Pastikan lagi ke panitia untuk hal penting.',
        'whatsapp' => 'Tanya panitia lewat WhatsApp',
        'masked' => 'Nomor panjang dan alamat email disembunyikan demi keamanan Anda.',
        'tooFast' => 'Pertanyaan terlalu cepat. Tunggu sebentar, lalu coba lagi.',
        'tooLong' => 'Pertanyaan terlalu panjang. Tulis lebih singkat, paling banyak {max} huruf.',
        'failed' => 'Jawaban belum bisa dimuat. Periksa sambungan internet Anda, lalu coba lagi.',
        'retry' => 'Coba lagi',
        'clear' => 'Hapus percakapan',
    ],
];
