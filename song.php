<?php
require_once __DIR__ . '/includes/functions.php';
global $pdo;

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$song = null;
if ($id) {
    $stmt = $pdo->prepare("SELECT s.*, g.name AS genre_name,
                                  COALESCE(GROUP_CONCAT(DISTINCT ar.name SEPARATOR ', '), s.primary_artist_name, 'Unlisted artist') AS artist_name
                           FROM songs s
                           LEFT JOIN genres g ON g.id=s.genre_id
                           LEFT JOIN song_artists sa ON sa.song_id=s.id
                           LEFT JOIN artists ar ON ar.id=sa.artist_id AND ar.status='active'
                           WHERE s.id=? AND s.status='published'
                             AND NOT EXISTS (
                                 SELECT 1
                                 FROM song_artists hidden_sa
                                 JOIN artists hidden_ar ON hidden_ar.id=hidden_sa.artist_id
                                 WHERE hidden_sa.song_id=s.id AND hidden_ar.status<>'active'
                             )
                           GROUP BY s.id");
    $stmt->execute([$id]);
    $song = $stmt->fetch();
}

if (!$song) {
    http_response_code(404);
}
$pageTitle = $song ? $song['title'] : 'Song not found';
include __DIR__ . '/includes/header.php';
?>
<?php if (!$song): ?>
<div class="page-heading"><div class="container"><h1>Song not found</h1><p>This song is unavailable or has not been published.</p><a class="button secondary" href="<?= e(site_url('music.php')) ?>">Browse music</a></div></div>
<?php else: ?>
<section class="section"><div class="container">
    <article class="song-detail">
        <img class="song-detail-artwork" src="<?= e(asset_url($song['artwork'])) ?>" alt="<?= e($song['title']) ?> artwork">
        <div class="song-detail-content">
            <p class="eyebrow"><?= e($song['genre_name'] ?: 'Music') ?></p>
            <h1><?= e($song['title']) ?></h1>
            <p class="song-detail-artist"><?= e($song['artist_name']) ?></p>
            <div class="song-detail-meta">
                <span><?= e(format_date($song['release_date'])) ?></span>
                <span><?= e(format_duration((int) $song['duration_seconds'])) ?></span>
            </div>
            <section class="song-description" aria-labelledby="song-description-title">
                <h2 id="song-description-title">About this song</h2>
                <p><?= trim((string) $song['description']) !== '' ? nl2br(e($song['description'])) : 'No description has been added for this song yet.' ?></p>
            </section>
            <div class="song-detail-actions">
                <button class="button" type="button" data-song-url="<?= e(asset_url($song['audio_file'])) ?>" data-song-title="<?= e($song['title']) ?>" data-song-artist="<?= e($song['artist_name']) ?>" data-song-artwork="<?= e(asset_url($song['artwork'])) ?>" data-song-id="<?= (int) $song['id'] ?>">Play song</button>
                <?php if ($song['allow_downloads']): ?><a class="button secondary" href="<?= e(site_url('download.php?id=' . (int) $song['id'])) ?>">Download</a><?php endif; ?>
            </div>
            <a class="song-detail-back" href="<?= e(site_url('music.php')) ?>">&larr; Back to music</a>
        </div>
    </article>
</div></section>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
