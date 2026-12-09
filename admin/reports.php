<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();
global $pdo;

$periods = [
    '7d' => ['label' => 'Last 7 days', 'days' => 7],
    '30d' => ['label' => 'Last 30 days', 'days' => 30],
    '90d' => ['label' => 'Last 90 days', 'days' => 90],
    'all' => ['label' => 'All time', 'days' => null],
];
$period = isset($_GET['period']) && is_string($_GET['period']) && isset($periods[$_GET['period']])
    ? $_GET['period']
    : '30d';
$days = $periods[$period]['days'];
$playWhere = $days === null ? '' : " WHERE played_at >= DATE_SUB(NOW(), INTERVAL {$days} DAY)";
$downloadWhere = $days === null ? '' : " WHERE downloaded_at >= DATE_SUB(NOW(), INTERVAL {$days} DAY)";
$playlistWhere = $days === null ? '' : " WHERE added_at >= DATE_SUB(NOW(), INTERVAL {$days} DAY)";

$sortOptions = [
    'plays' => 'Most listened',
    'downloads' => 'Most downloaded',
    'saves' => 'Most added to playlists',
    'title' => 'Song title',
];
$sort = isset($_GET['sort']) && is_string($_GET['sort']) && isset($sortOptions[$_GET['sort']])
    ? $_GET['sort']
    : 'plays';
$sortColumns = [
    'plays' => 'play_count DESC, download_count DESC',
    'downloads' => 'download_count DESC, play_count DESC',
    'saves' => 'save_count DESC, play_count DESC',
    'title' => 's.title ASC',
];

$totals = $pdo->query(
    'SELECT (SELECT COUNT(*) FROM song_plays' . $playWhere . ') AS plays,
            (SELECT COUNT(*) FROM downloads' . $downloadWhere . ') AS downloads,
            (SELECT COUNT(*) FROM playlist_songs' . $playlistWhere . ') AS saves,
            (SELECT COUNT(*) FROM songs) AS songs'
)->fetch();

$songs = $pdo->query(
    "SELECT s.id, s.title, s.status,
            COALESCE(GROUP_CONCAT(DISTINCT ar.name ORDER BY ar.name SEPARATOR ', '), s.primary_artist_name, 'Unlisted artist') AS artist_name,
            COALESCE(plays.total, 0) AS play_count,
            COALESCE(downloads.total, 0) AS download_count,
            COALESCE(saves.total, 0) AS save_count
     FROM songs s
     LEFT JOIN song_artists sa ON sa.song_id = s.id
     LEFT JOIN artists ar ON ar.id = sa.artist_id
     LEFT JOIN (SELECT song_id, COUNT(*) AS total FROM song_plays{$playWhere} GROUP BY song_id) plays ON plays.song_id = s.id
     LEFT JOIN (SELECT song_id, COUNT(*) AS total FROM downloads{$downloadWhere} GROUP BY song_id) downloads ON downloads.song_id = s.id
     LEFT JOIN (SELECT song_id, COUNT(*) AS total FROM playlist_songs{$playlistWhere} GROUP BY song_id) saves ON saves.song_id = s.id
     GROUP BY s.id
     ORDER BY {$sortColumns[$sort]}, s.title ASC"
)->fetchAll();

$artists = $pdo->query(
    "SELECT ar.id, ar.name, ar.status,
            COUNT(DISTINCT s.id) AS song_count,
            COALESCE(SUM(plays.total), 0) AS play_count,
            COALESCE(SUM(downloads.total), 0) AS download_count,
            COALESCE(SUM(saves.total), 0) AS save_count
     FROM artists ar
     LEFT JOIN song_artists sa ON sa.artist_id = ar.id
     LEFT JOIN songs s ON s.id = sa.song_id
     LEFT JOIN (SELECT song_id, COUNT(*) AS total FROM song_plays{$playWhere} GROUP BY song_id) plays ON plays.song_id = s.id
     LEFT JOIN (SELECT song_id, COUNT(*) AS total FROM downloads{$downloadWhere} GROUP BY song_id) downloads ON downloads.song_id = s.id
     LEFT JOIN (SELECT song_id, COUNT(*) AS total FROM playlist_songs{$playlistWhere} GROUP BY song_id) saves ON saves.song_id = s.id
     GROUP BY ar.id
     ORDER BY play_count DESC, download_count DESC, ar.name ASC"
)->fetchAll();

$activitySql = "SELECT events.activity, s.title AS song_title,
                       COALESCE(artists.artist_names, s.primary_artist_name, 'Unlisted artist') AS artist_name,
                       events.occurred_at
                FROM (
                    SELECT 'Listen' AS activity, id AS event_id, song_id, played_at AS occurred_at FROM song_plays{$playWhere}
                    UNION ALL
                    SELECT 'Download' AS activity, id AS event_id, song_id, downloaded_at AS occurred_at FROM downloads{$downloadWhere}
                    UNION ALL
                    SELECT 'Playlist save' AS activity, id AS event_id, song_id, added_at AS occurred_at FROM playlist_songs{$playlistWhere}
                ) events
                JOIN songs s ON s.id = events.song_id
                LEFT JOIN (
                    SELECT sa.song_id, GROUP_CONCAT(ar.name ORDER BY ar.name SEPARATOR ', ') AS artist_names
                    FROM song_artists sa
                    JOIN artists ar ON ar.id = sa.artist_id
                    GROUP BY sa.song_id
                ) artists ON artists.song_id = s.id
                ORDER BY events.occurred_at DESC
                LIMIT 25";
$activity = $pdo->query($activitySql)->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Performance reports | <?= e(setting('site_name')) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(site_url('assets/css/variables.css?v=20261207-1')) ?>">
    <link rel="stylesheet" href="<?= e(site_url('assets/css/style.css?v=20261209-1')) ?>">
</head>
<body>
<div class="admin-shell">
    <aside class="admin-sidebar">
        <a class="brand" href="<?= e(site_url('admin/index.php')) ?>"><span class="brand-mark">KS</span><span>Admin</span></a>
        <a href="<?= e(site_url('admin/index.php')) ?>">Dashboard</a>
        <a href="<?= e(site_url('admin/artists.php')) ?>">Artists</a>
        <a href="<?= e(site_url('admin/songs.php')) ?>">Songs</a>
        <a href="<?= e(site_url('admin/reports.php')) ?>" aria-current="page">Reports</a>
        <a href="<?= e(site_url('admin/studio.php')) ?>">Studio bookings</a>
        <a href="<?= e(site_url('admin/uploads.php')) ?>">Uploads</a>
        <a href="<?= e(site_url('index.php')) ?>" target="_blank" rel="noopener">View website</a>
        <a href="<?= e(site_url('admin/logout.php')) ?>">Logout</a>
    </aside>
    <main class="admin-main">
        <header class="admin-page-heading">
            <div>
                <p class="eyebrow">Insights</p>
                <h1>Performance reports</h1>
                <p>See what listeners are playing, downloading, and saving across songs and artists.</p>
            </div>
            <form class="report-filter" method="get" action="<?= e(site_url('admin/reports.php')) ?>">
                <label for="report-period">Reporting period</label>
                <select class="form-control" id="report-period" name="period" onchange="this.form.submit()">
                    <?php foreach ($periods as $value => $option): ?>
                        <option value="<?= e($value) ?>" <?= $period === $value ? 'selected' : '' ?>><?= e($option['label']) ?></option>
                    <?php endforeach; ?>
                </select>
                <noscript><button class="button" type="submit">Apply</button></noscript>
            </form>
        </header>

        <section class="stats-grid report-stats" aria-label="Performance summary">
            <article class="stat-card"><span>Recorded listens</span><strong><?= number_format((int) $totals['plays']) ?></strong><small>Song play events</small></article>
            <article class="stat-card"><span>Downloads</span><strong><?= number_format((int) $totals['downloads']) ?></strong><small>Recorded download requests</small></article>
            <article class="stat-card"><span>Playlist saves</span><strong><?= number_format((int) $totals['saves']) ?></strong><small>Songs added to playlists</small></article>
            <article class="stat-card"><span>Catalog songs</span><strong><?= number_format((int) $totals['songs']) ?></strong><small>All statuses included</small></article>
        </section>

        <section class="admin-report-section">
            <div class="report-section-heading">
                <div><p class="eyebrow">Song catalog</p><h2>Every song</h2><p>Ranked by the selected performance metric; counts use the selected period.</p></div>
                <nav class="report-sort" aria-label="Sort songs">
                    <?php foreach ($sortOptions as $value => $label): ?>
                        <a class="<?= $sort === $value ? 'active' : '' ?>" href="<?= e(site_url('admin/reports.php?period=' . $period . '&sort=' . $value)) ?>"><?= e($label) ?></a>
                    <?php endforeach; ?>
                </nav>
            </div>
            <div class="admin-table-wrap">
                <table class="admin-table report-table">
                    <thead><tr><th>Song</th><th>Status</th><th>Listens</th><th>Downloads</th><th>Playlist saves</th></tr></thead>
                    <tbody>
                    <?php if (!$songs): ?>
                        <tr><td colspan="5" class="report-empty">No songs have been added yet.</td></tr>
                    <?php else: foreach ($songs as $song): ?>
                        <tr>
                            <td><strong><?= e($song['title']) ?></strong><span class="report-subtext"><?= e($song['artist_name']) ?></span></td>
                            <td><span class="status-pill status-<?= e($song['status']) ?>"><?= e(ucfirst($song['status'])) ?></span></td>
                            <td><?= number_format((int) $song['play_count']) ?></td>
                            <td><?= number_format((int) $song['download_count']) ?></td>
                            <td><?= number_format((int) $song['save_count']) ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="admin-report-section">
            <div class="report-section-heading">
                <div><p class="eyebrow">Artist performance</p><h2>Artist leaderboard</h2><p>Engagement totals for songs credited to each artist.</p></div>
            </div>
            <div class="admin-table-wrap">
                <table class="admin-table report-table">
                    <thead><tr><th>Artist</th><th>Tracks</th><th>Listens</th><th>Downloads</th><th>Playlist saves</th></tr></thead>
                    <tbody>
                    <?php if (!$artists): ?>
                        <tr><td colspan="5" class="report-empty">No artist profiles have been added yet.</td></tr>
                    <?php else: foreach ($artists as $artist): ?>
                        <tr>
                            <td><strong><?= e($artist['name']) ?></strong><span class="report-subtext"><?= e(ucfirst($artist['status'])) ?> profile</span></td>
                            <td><?= number_format((int) $artist['song_count']) ?></td>
                            <td><?= number_format((int) $artist['play_count']) ?></td>
                            <td><?= number_format((int) $artist['download_count']) ?></td>
                            <td><?= number_format((int) $artist['save_count']) ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="admin-report-section">
            <div class="report-section-heading">
                <div><p class="eyebrow">Latest engagement</p><h2>Recent activity</h2><p>The 25 latest recorded listens, downloads, and playlist saves.</p></div>
            </div>
            <div class="admin-table-wrap">
                <table class="admin-table report-table">
                    <thead><tr><th>Activity</th><th>Song</th><th>Artist</th><th>When</th></tr></thead>
                    <tbody>
                    <?php if (!$activity): ?>
                        <tr><td colspan="4" class="report-empty">No listener activity recorded for this period.</td></tr>
                    <?php else: foreach ($activity as $event): ?>
                        <tr>
                            <td><span class="activity-pill"><?= e($event['activity']) ?></span></td>
                            <td><strong><?= e($event['song_title']) ?></strong></td>
                            <td><?= e($event['artist_name']) ?></td>
                            <td><?= e(date('M j, Y · g:i a', strtotime($event['occurred_at']))) ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
            <p class="report-note">Listens count visits to the play endpoint. Playlist saves count each song added to a playlist. Artist page views are not currently tracked.</p>
        </section>
    </main>
</div>
</body>
</html>
