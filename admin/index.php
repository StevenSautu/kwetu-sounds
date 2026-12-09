<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();
global $pdo;
$stats = [
    'Total artists' => (int) $pdo->query('SELECT COUNT(*) FROM artists')->fetchColumn(),
    'Total songs' => (int) $pdo->query('SELECT COUNT(*) FROM songs')->fetchColumn(),
    'Published songs' => (int) $pdo->query("SELECT COUNT(*) FROM songs WHERE status='published'")->fetchColumn(),
    'Pending submissions' => (int) $pdo->query("SELECT COUNT(*) FROM songs WHERE status='pending'")->fetchColumn(),
    'Total downloads' => (int) $pdo->query('SELECT COUNT(*) FROM downloads')->fetchColumn(),
    'Studio requests' => (int) $pdo->query("SELECT COUNT(*) FROM studio_bookings WHERE status='requested'")->fetchColumn(),
];
$plays = (int) $pdo->query('SELECT COUNT(*) FROM song_plays')->fetchColumn();
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Admin dashboard | <?= e(setting('site_name')) ?></title><link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet"><link rel="stylesheet" href="<?= e(site_url('assets/css/variables.css?v=20261207-1')) ?>"><link rel="stylesheet" href="<?= e(site_url('assets/css/style.css?v=20261209-1')) ?>"></head><body><div class="admin-shell">
<aside class="admin-sidebar"><a class="brand" href="<?= e(site_url('admin/index.php')) ?>"><span class="brand-mark">KS</span><span>Admin</span></a><a href="<?= e(site_url('admin/index.php')) ?>" aria-current="page">Dashboard</a><a href="<?= e(site_url('admin/artists.php')) ?>">Artists</a><a href="<?= e(site_url('admin/songs.php')) ?>">Songs</a><a href="<?= e(site_url('admin/reports.php')) ?>">Reports</a><a href="<?= e(site_url('admin/studio.php')) ?>">Studio bookings</a><a href="<?= e(site_url('admin/uploads.php')) ?>">Uploads</a><a href="<?= e(site_url('index.php')) ?>" target="_blank" rel="noopener">View website</a><a href="<?= e(site_url('admin/logout.php')) ?>">Logout</a></aside>
<main class="admin-main"><header class="admin-page-heading"><div><p class="eyebrow">Overview</p><h1>Dashboard</h1><p>Welcome back, <?= e($_SESSION['user']['name']) ?>. Here’s what’s happening across Kwetu Sounds.</p></div><a class="button" href="<?= e(site_url('admin/reports.php')) ?>">View performance reports</a></header><div class="stats-grid"><?php foreach ($stats as $label => $value): ?><div class="stat-card"><strong><?= number_format($value) ?></strong><span><?= e($label) ?></span></div><?php endforeach; ?><div class="stat-card"><strong><?= number_format($plays) ?></strong><span>Total recorded listens</span></div></div></main>
</div></body></html>