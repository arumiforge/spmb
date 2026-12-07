<?php
/**
 * Root view of every React page (D-132, plan 1.2). The Inertia client reads the page object from the
 * JSON script tag (Inertia v3) and mounts into #app. Brand colour from settings (white label, D-075).
 *
 * @var array<string, mixed>          $page
 * @var string                        $pageJson JSON with <, >, &, ' and " escaped as \u00XX
 * @var App\Libraries\Inertia\Vite    $vite
 * @var string                        $brand
 * @var string                        $appName
 * @var string                        $locale
 * @var string                        $dir
 */
?>
<!doctype html>
<html lang="<?= esc($locale, 'attr') ?>" dir="<?= esc($dir, 'attr') ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="application-name" content="<?= esc($appName, 'attr') ?>">
    <meta name="robots" content="noindex">
    <title><?= esc($title ?? $appName) ?></title>
    <link rel="icon" href="<?= esc(school_favicon_url(), 'attr') ?>">
    <script>try{if(localStorage.getItem('spmb-theme')==='dark')document.documentElement.classList.add('dark')}catch(e){}</script>
    <style>:root { --brand: <?= esc($brand, 'css') ?>; }</style>
    <?= $vite->tags('resources/js/app.tsx') ?>
</head>
<body>
    <script data-page="app" type="application/json"><?= $pageJson ?></script>
    <div id="app"></div>
</body>
</html>
