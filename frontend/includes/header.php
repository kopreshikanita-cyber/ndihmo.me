<?php

require_once __DIR__ . '/helpers.php';

$pageTitle = $pageTitle ?? 'ndihmo.me';
$pageDescription = $pageDescription ?? 'ndihmo.me – Platforma për ndihmë dhe solidaritet e Kryqit të Kuq të Kosovës.';
$activePage = $activePage ?? '';
$requireAuth = $requireAuth ?? false;
$roles = $roles ?? [];
$bodyClass = $bodyClass ?? '';

$navItems = [
    'ballina'      => ['Ballina', 'index.php'],
    'rreth-nesh'   => ['Rreth Nesh', 'rreth-nesh.php'],
    'kerko-ndihme' => ['Kërko Ndihmë', 'kerko-ndihme.php'],
    'ofro-ndihme'  => ['Ofro Ndihmë', 'ofro-ndihme.php'],
    'kontakti'     => ['Kontakti', 'kontakti.php'],
];
?>
<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= e($pageDescription) ?>">
    <meta name="theme-color" content="#c8102e">
    <title><?= e($pageTitle) ?> | ndihmo.me</title>
    <link rel="icon" type="image/svg+xml" href="<?= asset('img/favicon.svg') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap">
    <link rel="stylesheet" href="<?= asset('css/base.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/components.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/pages.css') ?>">
    <?php if ($activePage === 'admin'): ?>
    <link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
    <?php endif; ?>
</head>
<body class="<?= e($bodyClass) ?>" data-page="<?= e($activePage) ?>" data-require-auth="<?= $requireAuth ? '1' : '0' ?>" data-roles="<?= e(implode(',', $roles)) ?>">
<header class="site-header">
    <div class="container">
        <a class="brand" href="index.php" aria-label="ndihmo.me – Ballina">
            <img src="<?= asset('img/logo.svg') ?>" alt="" width="38" height="38">
            <span class="brand-name">ndihmo<span>.me</span></span>
        </a>
        <nav class="main-nav" aria-label="Navigimi kryesor">
            <?php foreach ($navItems as $key => [$label, $href]): ?>
                <a href="<?= e($href) ?>" class="<?= $activePage === $key ? 'active' : '' ?>"><?= e($label) ?></a>
            <?php endforeach; ?>
        </nav>
        <div class="nav-actions" id="nav-actions">
            <a class="btn btn-ghost btn-sm" href="kycu.php">Kyçu</a>
            <a class="btn btn-primary btn-sm guest-register" href="regjistrohu.php">Regjistrohu</a>
        </div>
        <button class="nav-toggle" type="button" aria-label="Hap menynë" aria-expanded="false"><span></span><span></span><span></span></button>
    </div>
</header>
<main id="main">
