## Menyambungkan layanan WhatsApp (Fonnte)

Pesan WhatsApp terkirim otomatis dari server lewat gateway **Fonnte**. Akun dan kuota Fonnte dibayar sekolah. Halaman **Layanan WhatsApp** hanya bisa dibuka Super Admin.

1. Buat akun di fonnte.com. Di dashboard Fonnte, tambahkan perangkat (device) dengan nomor WhatsApp sekolah, lalu sambungkan dengan memindai kode QR dari aplikasi WhatsApp di ponsel itu.
2. Di menu **Device** dashboard Fonnte, salin **token** perangkat tersebut.
3. Di SPMB, pada menu kiri bagian **Pengaturan**, pilih **Layanan WhatsApp**.
4. Di **Layanan pengirim**, pilih **Fonnte**.
5. Tempel token di **Token perangkat Fonnte**. Token disimpan terenkripsi dan tidak pernah ditampilkan lagi. Halaman hanya menunjukkan 4 karakter terakhirnya.
6. Isi **Nomor WhatsApp pengirim** dengan nomor perangkat di Fonnte, misalnya 0812 3456 7890, lalu tekan **Simpan pengaturan**.
7. Di **Kirim pesan uji**, isi **Nomor WhatsApp tujuan** dengan nomor Anda, lalu tekan **Kirim pesan uji**. Jika pesan sampai, layanan sudah tersambung.

**Keadaan sekarang** di atas halaman menunjukkan hasilnya: **Tersambung**, **Uji coba**, atau **Belum tersambung**.

> **Tips:** Untuk mengganti token, tempel token baru lalu simpan. Biarkan kolom token kosong untuk tetap memakai token yang tersimpan. Tombol **Hapus token** menghentikan pengiriman otomatis sampai token baru diisi.

- Jika muncul peringatan kunci enkripsi belum diisi, maka isi `encryption.key` di `.env` server (`php spark key:generate`) sebelum menyimpan token. Jangan mengganti kunci ini setelah token tersimpan, karena token lama tidak bisa dibaca lagi.
- Jika keadaan tertulis "token belum tersimpan atau tidak bisa dibuka", maka tempel ulang token dari dashboard Fonnte, lalu simpan.
- Jika pesan uji gagal dengan "Token layanan WhatsApp tidak berlaku", maka salin ulang token dari menu **Device**. Jika gagal dengan "Nomor pengirim sedang tidak tersambung", maka pindai ulang kode QR perangkat di Fonnte.
- Jika riwayat menunjukkan "Kuota layanan WhatsApp habis", maka isi ulang kuota di dashboard Fonnte. Pesan yang gagal bisa dikirim ulang dari **Riwayat Pesan**.

## Mengatur kecepatan kirim

WhatsApp bisa memblokir nomor yang mengirim terlalu banyak pesan dalam waktu singkat. Kirim pelan-pelan.

1. Buka **Pengaturan → Layanan WhatsApp**, bagian **Kecepatan kirim**.
2. Atur **Pesan per putaran**: berapa pesan yang dikirim setiap menit (bawaan 30).
3. Atur **Jeda antarpesan (detik)**: waktu tunggu antara dua pesan (bawaan 2 detik).
4. Atur **Percobaan paling banyak**: berapa kali pesan dicoba sebelum ditandai **Gagal**.
5. Tekan **Simpan pengaturan**.

> **Tips:** Pesan yang gagal karena gangguan sementara (layanan sibuk, perangkat terputus, waktu habis) dicoba lagi setelah 1, 5, 15, lalu 60 menit. Penolakan tetap, misalnya token tidak berlaku atau nomor tujuan salah, langsung ditandai **Gagal**.

## Memasang alamat laporan status (webhook)

Fonnte melaporkan status pesan (terkirim, sampai, dibaca) ke alamat khusus. Tanpa alamat ini, pesan berhenti di status **Terkirim**.

1. Buka **Pengaturan → Layanan WhatsApp**, bagian **Alamat laporan status (webhook)**. Alamat dibuat saat pengaturan pertama kali disimpan.
2. Tekan **Salin alamat**.
3. Di dashboard Fonnte, buka **Device**, tekan **Edit** pada perangkat sekolah, lalu tempel alamat itu di isian webhook status pesan. Simpan di Fonnte.
4. Kirim satu pesan dari **Kirim Pesan**, lalu periksa di **Riwayat Pesan** bahwa statusnya berubah menjadi **Sampai** atau **Dibaca**.

> **Tips:** Alamat ini memuat kode rahasia. Laporan tanpa kode yang benar, atau untuk perangkat lain, ditolak dan tidak disimpan.

- Jika alamat ini pernah tersebar ke orang lain, maka tekan **Buat alamat baru**, lalu tekan **Buat alamat baru** sekali lagi. Alamat lama langsung tidak berlaku. Tempel alamat baru di Fonnte.
- Jika status tidak pernah berubah dari **Terkirim**, maka periksa alamat webhook di Fonnte. Alamat harus sama persis dengan yang tertulis di halaman ini.

## Mode uji coba dan tanpa layanan

- **Uji coba**: untuk demo dan latihan. Pesan tidak benar-benar dikirim, tetapi tercatat di riwayat dengan status **Terkirim**, seperti pesan sungguhan. Halaman **Kirim Pesan** menampilkan "Mode uji coba: pesan tidak benar-benar dikirim."
- **Tidak ada**: server tidak mengirim pesan dan tidak ada pesan yang masuk antrean. Pesan otomatis (pendaftaran diterima, hasil seleksi terbit) tidak terkirim. Panitia memakai tombol **Buka WhatsApp**: WhatsApp terbuka dengan pesan yang sudah terisi, lalu panitia menekan kirim sendiri.

- Jika server memakai Fonnte tetapi token belum diisi, maka sistem berlaku seperti **Tidak ada** sampai token tersimpan.

## Pengiriman dari server

Server mengirim antrean pesan setiap menit lewat timer systemd `spmb-pesan@<env>.timer`, yang aktif bersama timer `spmb-tasks@<env>.timer`. Setiap putaran mengirim paling banyak **Pesan per putaran** pesan, dengan jeda yang diatur, dan melepas pesan yang macet lebih dari 10 menit.

1. Untuk mengirim antrean sekarang juga, jalankan `spmb pesan <env>` di server, misalnya `spmb pesan production`.
2. Untuk memeriksa timer, jalankan `systemctl status spmb-pesan@production.timer`.
3. Di lingkungan pengembangan, jalankan `php spark pesan:kirim` (bisa ditambah `--batas 10`).

- Jika pesan lama tetap **Menunggu dikirim**, maka periksa bahwa timer `spmb-pesan@<env>.timer` aktif dan layanan WhatsApp tersambung. `spmb tasks <env>` juga mengirim antrean setiap jam sebagai cadangan.
