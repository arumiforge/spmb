{{-- Shared page wrapper for every PDF template (D-170, D-193). Templates extend it and fill `content`. --}}
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>{{ $pdfTitle }}</title>
<style>
@page { size: {{ $pdfOptions['width'] }}mm {{ $pdfOptions['height'] }}mm; margin: {{ implode('mm ', $pdfOptions['margins']) }}mm; }
{!! $pdfCss !!}
</style>
</head>
<body data-pdf-options='@json($pdfOptions)'>
@yield('content')
</body>
</html>
