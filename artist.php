<?php
require_once __DIR__ . '/includes/functions.php';
global $pdo;
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$slug = trim((string) ($_GET['slug'] ?? ''));
$sql = 'SELECT * FROM artists WHERE status=:status';
$params = ['status' => 'active'];
if ($id) { $sql .= ' AND id=:id'; $params['id'] = $id; }
elseif ($slug !== '') { $sql .= ' AND slug=:slug'; $params['slug'] = $slug; }
else { $sql .= ' AND 1=0'; }
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$artist = $stmt->fetch();
if (!$artist) { http_response_code(404); }
$pageTitle = $artist ? $artist['name'] : 'Artist not found';
include __DIR__ . '/includes/header.php';
if (!$artist): ?>
<div class="page-heading"><div class="container"><h1>Artist not found</h1><p>This artist is unavailable or inactive.</p></div></div>
<?php else:
$social = $pdo->prepare('SELECT * FROM artist_social_links WHERE artist_id=?');
$social->execute([(int) $artist['id']]);
$links = $social->fetchAll();
$songStmt = $pdo->prepare("SELECT s.*, g.name genre_name
                           FROM songs s JOIN song_artists sa ON sa.song_id=s.id
                           LEFT JOIN genres g ON g.id=s.genre_id
                           WHERE sa.artist_id=? AND s.status='published'
                           ORDER BY s.release_date DESC, s.published_at DESC");
$songStmt->execute([(int) $artist['id']]);
$songs = $songStmt->fetchAll();
$albumStmt = $pdo->prepare("SELECT * FROM albums WHERE artist_id=? AND status='published' ORDER BY release_date DESC");
$albumStmt->execute([(int) $artist['id']]);
$albums = $albumStmt->fetchAll();
?>
<section class="artist-hero"><div class="container artist-hero-inner"><img src="<?= e(asset_url($artist['profile_image'])) ?>" alt="<?= e($artist['name']) ?>"><div><h1><?= e($artist['name']) ?></h1><?php if ($artist['verification_status'] === 'verified'): ?><span class="verified">Verified artist</span><?php endif; ?><p><?= e($artist['biography'] ?: 'No biography has been added yet.') ?></p><p><strong><?= e($artist['location'] ?: $artist['country']) ?></strong></p><div class="social-links"><?php foreach ($links as $link): ?><a href="<?= e($link['url']) ?>" target="_blank" rel="noopener"><?= e(ucfirst($link['platform'])) ?></a><?php endforeach; ?></div></div></div></section>
<section class="section"><div class="container"><div class="section-head"><h2>Published songs</h2></div><?php if ($songs): ?><div class="song-table"><?php foreach ($songs as $song): ?><div class="song-row"><a href="<?= e(site_url('song.php?id=' . (int) $song['id'])) ?>"><img src="<?= e(asset_url($song['artwork'])) ?>" alt="<?= e($song['title']) ?> artwork"></a><div><strong><a href="<?= e(site_url('song.php?id=' . (int) $song['id'])) ?>"><?= e($song['title']) ?></a></strong><br><span><?= e($song['genre_name'] ?: 'Music') ?></span></div><span class="hide-mobile"><?= e(format_date($song['release_date'])) ?></span><span class="hide-mobile"><?= e(format_duration((int) $song['duration_seconds'])) ?></span><a class="icon-button primary" href="<?= e(site_url('song.php?id=' . (int) $song['id'])) ?>">View song</a></div><?php endforeach; ?></div><?php else: ?><div class="empty-state">This artist does not have any published music yet.</div><?php endif; ?></div></section>
<section class="section"><div class="container"><div class="section-head"><h2>Albums and EPs</h2></div><?php if ($albums): ?><div class="card-grid"><?php foreach ($albums as $album): ?><article class="music-card"><img class="artwork" src="<?= e(asset_url($album['artwork'])) ?>" alt=""><div class="music-card-body"><h3><?= e($album['title']) ?></h3><p><?= e(ucfirst($album['album_type'])) ?> · <?= e(format_date($album['release_date'])) ?></p></div></article><?php endforeach; ?></div><?php else: ?><div class="empty-state">No albums or EPs have been published yet.</div><?php endif; ?></div></section>
<?php endif; include __DIR__ . '/includes/footer.php'; ?>