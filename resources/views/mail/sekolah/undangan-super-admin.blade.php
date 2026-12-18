<x-mail::message>
# Halo, {{ $adminName }}

Akun Super Admin untuk **{{ $schoolName }}** sudah siap. Dengan akun ini, Anda bisa mengatur sekolah, membuat akun
staf, dan membuka pendaftaran murid baru.

Kata sandi sementara tidak kami kirim lewat email. Tim Arumi Studios akan memberikannya langsung kepada Anda.
Saat pertama kali masuk, Anda diminta membuat kata sandi baru.

<x-mail::button :url="$signInUrl">
Masuk ke {{ $schoolName }}
</x-mail::button>

Masuk memakai email ini. Kalau tombol di atas tidak bisa dibuka, salin alamat ini ke browser:
{{ $signInUrl }}

Kalau Anda merasa tidak meminta akun ini, abaikan saja email ini.

Salam,<br>
Tim Arumi Studios
</x-mail::message>
