## Mewajibkan verifikasi dua langkah

1. Di menu kiri, pilih **Keamanan**.
2. Semua peran tampil di daftar. Centang peran yang wajib memakai verifikasi dua langkah. Tulisan di kanan, misalnya "3 dari 5 pengguna sudah aktif", menunjukkan berapa pengguna dengan peran itu yang sudah mengaktifkannya.
3. Tekan **Simpan**.

Pengguna dengan peran tersebut akan diarahkan ke halaman pengaktifan sebelum bisa memakai dasbor.

> **Tips:** Wajibkan dulu untuk Super Admin dan Admin Sekolah, karena akun ini dapat mengubah data paling banyak.

## Menyalakan atau mematikan fitur

Matikan fitur yang tidak dipakai sekolah agar menu tetap ringkas.

1. Di menu kiri, pilih **Fitur**.
2. Geser tombol di samping fitur ke **Menyala** atau **Mati**.
3. Tekan **Simpan Perubahan**.
4. Baca pesan yang muncul, lalu tekan **Simpan Perubahan** sekali lagi untuk memastikan. Tekan **Batal** jika ingin memeriksa lagi.

Fitur yang dimatikan langsung hilang dari menu, halaman, dan panduan semua petugas. Datanya tetap tersimpan dan muncul lagi saat fitur dinyalakan kembali.

> **Tips:** Fitur dasar (Pengaturan, Pengguna, Profil Saya, Panduan, Riwayat Perubahan) selalu menyala.

- Jika di bawah sebuah fitur tertulis "Bisa dinyalakan setelah fitur … menyala", maka nyalakan dulu fitur yang disebut itu. Tombolnya akan bisa digeser setelah itu.
- Jika fitur yang baru dinyalakan belum muncul di menu, maka muat ulang halaman.

## Melihat kondisi server

Halaman ini membantu memeriksa apakah server siap dipakai, misalnya apakah foto dari ponsel bisa diunggah.

1. Di menu kiri, pilih **Kondisi server**.
2. Lihat kotak di atas: hijau berarti aman, kuning perlu diperhatikan, merah ada masalah.
3. Lihat baris yang berwarna kuning atau merah. Bagian **Ekstensi PHP** tertutup jika semuanya aman; tekan judulnya untuk membukanya. Keterangan kecil di bawah nama baris menjelaskan apa yang perlu dilakukan.

Angka **Berkas terbesar yang bisa diunggah sekarang** harus sama atau lebih besar dari batas berkas terbesar di **Daftar Berkas**. Batas PHP diatur di `docker/php/spmb.ini`, batas Nginx di `docker/nginx/spmb.conf`; setelah mengubahnya jalankan `spmb deploy staging`, periksa, lalu `spmb deploy production`.

> **Tips:** Halaman ini hanya membaca. Tidak ada pengaturan yang berubah saat halaman dibuka.
