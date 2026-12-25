## Menambah komponen nilai

Komponen nilai adalah hal yang dinilai pada tes, misalnya Akademik atau Baca tulis. Setiap komponen menjadi satu kolom saat petugas mengisi nilai.

1. Buka halaman [Komponen Nilai](route:pengaturan.tes.nilai), lalu tekan **Tambah komponen**.
2. Isi **Nama komponen**. **Kode** terisi sendiri dari nama itu.
3. Pilih bentuk nilainya: **Angka** atau **Pilihan**.
4. Lengkapi isian sesuai bentuknya, lalu tekan **Simpan**.

Isian setiap bentuk berbeda:

- **Angka:** isi **Nilai terendah** dan **Nilai tertinggi**, misalnya 0 dan 100. Petugas hanya bisa mengetik angka di antara keduanya.
- **Pilihan:** tulis semua pilihan di **Pilihan nilai** dan pisahkan dengan koma, misalnya A, B, C. Petugas tinggal memilih salah satu.

> **Tips:** Siapkan semua komponen sebelum hari tes supaya petugas bisa langsung mengisi nilai.

- Jika kode sudah dipakai komponen lain, maka ganti kodenya.
- Jika tahun ajaran baru dimulai, maka atur lagi komponennya. Setiap tahun ajaran punya komponen sendiri.

## Memahami bobot nilai

**Bobot** menunjukkan seberapa besar pengaruh satu komponen pada rata-rata nilai. Bobot tidak wajib diisi dan hanya ada pada komponen **Angka**.

Contoh: Akademik berbobot 2 dan Baca tulis berbobot 1. Seorang anak mendapat 80 untuk Akademik dan 50 untuk Baca tulis.

1. Kalikan nilai Akademik dengan bobotnya: 80 × 2 = 160.
2. Kalikan nilai Baca tulis dengan bobotnya: 50 × 1 = 50.
3. Jumlahkan hasilnya: 160 + 50 = 210.
4. Bagi dengan jumlah bobot, yaitu 3. Hasilnya **70**.

Aplikasi menghitungnya sendiri. Hasilnya tampil di [Persetujuan Nilai](route:tes.nilai.persetujuan).

- Jika semua komponen sama penting, maka isi bobot yang sama, misalnya 1.
- Jika bobot dikosongkan, maka komponen itu tidak ikut dihitung di rata-rata.
- Jika ada nilai yang belum diisi, maka rata-ratanya dihitung dari nilai yang sudah ada.

## Mengatur urutan komponen

Urutan komponen sama dengan urutan kolom saat mengisi nilai.

1. Buka [Komponen Nilai](route:pengaturan.tes.nilai).
2. Seret komponen ke tempat yang Anda mau, atau pakai tombol panah.

## Mengubah, menghentikan, atau menghapus komponen

- **Ubah:** mengganti nama, bobot, atau isian lain. Jika bobot berubah, rata-rata nilai dihitung ulang.
- **Jangan dipakai:** menghentikan komponen tanpa membuang nilainya. Kolomnya tidak tampil lagi dan nilainya tidak ikut dihitung.
- **Pakai lagi:** menampilkan kembali komponen yang dihentikan.
- **Hapus:** membuang komponen yang belum punya nilai. Komponen yang dihapus tidak bisa dikembalikan.

Setelah ada nilai yang diisi, bentuk nilai, nilai terendah, nilai tertinggi, dan daftar pilihannya tidak bisa diubah lagi. Ini menjaga nilai yang sudah masuk tetap benar.

- Jika aturan nilainya memang harus berbeda, maka buat komponen baru dan pilih **Jangan dipakai** pada komponen lama.
- Jika komponen tidak bisa dihapus, maka komponen itu sudah punya nilai. Pilih **Jangan dipakai**.
