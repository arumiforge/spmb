<x-mail::message>
# {{ $greeting }}

@foreach ($paragraphs as $paragraph)
{{ $paragraph }}

@endforeach
@if ($actionUrl !== null && $actionLabel !== null)
<x-mail::button :url="$actionUrl">
{{ $actionLabel }}
</x-mail::button>

Kalau tombol di atas tidak bisa dibuka, salin alamat ini ke browser:
{{ $actionUrl }}

@endif
Kalau ada pertanyaan, balas saja email ini.

Salam,<br>
Tim Arumi Studios
</x-mail::message>
