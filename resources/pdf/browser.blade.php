{{--
    Page of the browser PDF engine (App\Pdf\Drivers\BrowserDriver, D-195). The PDF is made on the viewer's device by
    resources/js/pdf/browser.js from the JSON payload below (document HTML, page set-up, file name, fonts).
    No inline script or style, so a strict CSP needs nothing extra. Nothing here is per school.
--}}
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>{{ $title }}</title>
{!! $scripts !!}
</head>
<body>
<main>
    <h1>{{ $title }}</h1>
    <p id="spmb-pdf-status" role="status" aria-live="polite" data-state="waiting">Menyiapkan PDF…</p>
    <p>Nama berkas: {{ $filename }}</p>
    <div id="spmb-pdf-actions"></div>
    <noscript><p>PDF ini dibuat langsung di perangkat Anda. Nyalakan JavaScript di peramban, lalu muat ulang halaman ini.</p></noscript>
</main>
<script type="application/json" id="spmb-pdf">{!! $payload !!}</script>
</body>
</html>
