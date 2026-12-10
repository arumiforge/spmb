<?php
/**
 * Root view of every React page (D-132, plan 1.2). The Inertia client reads the page object from the
 * JSON script tag (Inertia v3) and mounts into #app. Brand colour from settings (white label, D-075).
 *
 * Server-side rendering (D-142): when the page asked for it and spmb-ssr answered, $ssr holds the head tags
 * and the body (the same JSON script tag plus `<div data-server-rendered="true" id="app">`), which the client
 * hydrates. Otherwise the client renders into the empty #app as before.
 * Public pages are indexable ($robots "index, follow", with hreflang links); staff pages stay "noindex".
 *
 * @var array<string, mixed>          $page
 * @var string                        $pageJson JSON with <, >, &, ' and " escaped as \u00XX
 * @var App\Libraries\Inertia\Vite    $vite
 * @var string                        $brand
 * @var string                        $appName
 * @var string                        $locale
 * @var string                        $dir
 * @var string                        $robots
 * @var array{head: string, body: string}|null $ssr
 * @var string|null                   $description Public pages (PublicProps::seo): meta description and link previews
 * @var string|null                   $canonical
 * @var string|null                   $shareImage
 * @var bool|null                     $largeShare
 */
use App\Libraries\Locales;

$robots ??= 'noindex';
$ssr ??= null;
$public = $robots !== 'noindex';
$languages = $public ? Locales::enabled() : [];
?>
<!doctype html>
<html lang="<?= esc($locale, 'attr') ?>" dir="<?= esc($dir, 'attr') ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="application-name" content="<?= esc($appName, 'attr') ?>">
    <meta name="robots" content="<?= esc($robots) ?>">
<?php if ($ssr === null || ! str_contains($ssr['head'], '<title')) : ?>
    <title><?= esc($title ?? $appName) ?></title>
<?php endif ?>
<?php if ($public && isset($description)) : ?>
    <meta name="description" content="<?= esc($description) ?>">
    <meta name="theme-color" content="<?= esc($brand) ?>">
    <link rel="canonical" href="<?= esc($canonical ?? current_url()) ?>">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="<?= esc((string) setting('School.name')) ?>">
    <meta property="og:title" content="<?= esc($title ?? $appName) ?>">
    <meta property="og:description" content="<?= esc($description) ?>">
    <meta property="og:url" content="<?= esc($canonical ?? current_url()) ?>">
    <meta property="og:locale" content="<?= esc(Locales::OG[$locale] ?? 'id_ID') ?>">
<?php foreach ($languages as $language) : ?>
<?php if ($language !== $locale) : ?>
    <meta property="og:locale:alternate" content="<?= esc(Locales::OG[$language]) ?>">
<?php endif ?>
<?php endforeach ?>
<?php if (! empty($shareImage)) : ?>
    <meta property="og:image" content="<?= esc($shareImage) ?>">
    <meta name="twitter:card" content="<?= ! empty($largeShare) ? 'summary_large_image' : 'summary' ?>">
<?php endif ?>
<?php endif ?>
<?php if (count($languages) > 1) : ?>
<?php foreach ($languages as $language) : ?>
    <link rel="alternate" hreflang="<?= esc($language, 'attr') ?>" href="<?= esc(Locales::currentUrlIn($language), 'attr') ?>">
<?php endforeach ?>
    <link rel="alternate" hreflang="x-default" href="<?= esc(Locales::currentUrlIn(Locales::DEFAULT), 'attr') ?>">
<?php endif ?>
    <link rel="icon" href="<?= esc(school_favicon_url(), 'attr') ?>">
    <script>try{if(localStorage.getItem('spmb-theme')==='dark')document.documentElement.classList.add('dark')}catch(e){}</script>
    <style>:root { --brand: <?= esc($brand, 'css') ?>; }</style>
    <?= $vite->tags('resources/js/app.tsx') ?>
<?php if ($ssr !== null && $ssr['head'] !== '') : ?>
    <?= $ssr['head'] ?>
<?php endif ?>
</head>
<body>
<?php if ($ssr !== null) : ?>
    <?= $ssr['body'] ?>
<?php else : ?>
    <script data-page="app" type="application/json"><?= $pageJson ?></script>
    <div id="app"></div>
<?php endif ?>
</body>
</html>
