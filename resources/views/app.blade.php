{{--
    Root view of every Inertia page (D-140). The language and direction come from the page locale (D-109), the
    brand colour and application name from the school (App\Http\Frontend\SchoolBranding, white label, D-165).
    Public pages (App\Http\Frontend\PublicRoute) are indexable and list their other languages (hreflang); every
    other page stays noindex. A page with the `seo` prop (Situs, D-237) takes robots and hreflang from that prop:
    SeoHead prints them through @inertiaHead, and without a server render this view prints the same values. With server-side rendering (D-142) @inertiaHead/@inertia carry the rendered head and
    body; without it (other pages, or the SSR server down) the browser renders into #app.
--}}
@php
    $branding = \App\Http\Frontend\SchoolBranding::current()->data();
    $locale = \App\Http\Frontend\Locales::current();
    $public = \App\Http\Frontend\PublicRoute::isPublic(request());
    $seo = $page['props']['seo'] ?? null;
    $languages = $public && $seo === null ? \App\Http\Frontend\SharedProps::languages(request()) : [];
@endphp
<!doctype html>
<html lang="{{ $locale }}" dir="{{ \App\Http\Frontend\Locales::dir($locale) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="application-name" content="{{ $branding->name }}">
@if ($seo === null)
    <meta name="robots" content="{{ $public ? 'index, follow' : 'noindex' }}">
@endif
    <meta name="theme-color" content="{{ $branding->primaryColor }}">
@if (count($languages) > 1)
@foreach ($languages as $language)
    <link rel="alternate" hreflang="{{ $language->code }}" href="{{ url($language->url) }}">
@endforeach
@endif
    <script>try{if(localStorage.getItem('spmb-theme')==='dark')document.documentElement.classList.add('dark')}catch(e){}</script>
    <style>:root{--brand:{{ $branding->primaryColor }}}</style>
    @vite('resources/js/app.tsx')
    @inertiaHead
@if ($seo !== null && empty($__inertiaSsrResponse))
    <meta name="robots" content="{{ $seo['robots'] }}">
@foreach ($seo['alternates'] as $alternate)
    <link rel="alternate" hreflang="{{ $alternate['hreflang'] }}" href="{{ $alternate['href'] }}">
@endforeach
@endif
    <title inertia>{{ $branding->name }}</title>
</head>
<body>
    @inertia
</body>
</html>
