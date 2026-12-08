<?php
require_once __DIR__ . '/functions.php';
start_secure_session();
$siteName = setting('site_name', 'Kwetu Sounds');
$settings = settings();
$current = basename($_SERVER['SCRIPT_NAME']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? $siteName) ?> | <?= e($siteName) ?></title>
    <meta name="description" content="<?= e(setting('site_description')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(site_url('assets/css/variables.css?v=20261207-1')) ?>">
    <link rel="stylesheet" href="<?= e(site_url('assets/css/style.css?v=20261207-4')) ?>">
</head>
<body data-base-url="<?= e(base_url()) ?>">
<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="<?= e(site_url('index.php')) ?>" aria-label="<?= e($siteName) ?> home">
            <span class="brand-mark">KS</span>
            <span><?= e($siteName) ?></span>
        </a>
        <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="main-nav">Menu</button>
        <nav class="main-nav" id="main-nav" aria-label="Main navigation">
            <a class="<?= $current === 'index.php' ? 'active' : '' ?>" href="<?= e(site_url('index.php')) ?>">Home</a>
            <a class="<?= $current === 'artists.php' ? 'active' : '' ?>" href="<?= e(site_url('artists.php')) ?>">Artists</a>
            <a class="<?= $current === 'music.php' ? 'active' : '' ?>" href="<?= e(site_url('music.php')) ?>">Music</a>
            <a class="<?= $current === 'top-10.php' ? 'active' : '' ?>" href="<?= e(site_url('top-10.php')) ?>">Top 10</a>
            <a class="<?= $current === 'studio.php' ? 'active' : '' ?>" href="<?= e(site_url('studio.php')) ?>">Studio</a>
        </nav>
        <form class="header-search" action="<?= e(site_url('music.php')) ?>" method="get" role="search">
            <label class="sr-only" for="header-search">Search music</label>
            <input id="header-search" type="search" name="q" placeholder="Search music" value="<?= e($_GET['q'] ?? '') ?>">
            <button type="submit" aria-label="Search">Search</button>
        </form>
    </div>
</header>
<main>