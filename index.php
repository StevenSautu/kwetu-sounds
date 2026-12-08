<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Home';

global $pdo;
$featured = $pdo->query("SELECT s.*, g.name genre_name,
                                 COALESCE(GROUP_CONCAT(DISTINCT ar.name SEPARATOR ', '), s.primary_artist_name, 'Unlisted artist') artist_name,
                                 GROUP_CONCAT(DISTINCT ar.slug SEPARATOR ',') artist_slug
                         FROM songs s
                         LEFT JOIN genres g ON g.id=s.genre_id
                         LEFT JOIN song_artists sa ON sa.song_id=s.id
                         LEFT JOIN artists ar ON ar.id=sa.artist_id
                         WHERE s.status='published' AND s.is_featured=1 AND (sa.artist_id IS NULL OR ar.status='active')
                         GROUP BY s.id ORDER BY s.published_at DESC LIMIT 8")->fetchAll();
if (!$featured) {
    $featured = get_published_songs(8);
}
$latest = get_published_songs(8);
$trending = $pdo->query("SELECT s.*, g.name genre_name,
                                 COALESCE(GROUP_CONCAT(DISTINCT ar.name SEPARATOR ', '), s.primary_artist_name, 'Unlisted artist') artist_name,
                                 GROUP_CONCAT(DISTINCT ar.slug SEPARATOR ',') artist_slug,
                                 COUNT(sp.id) play_count
                          FROM songs s
                          LEFT JOIN genres g ON g.id=s.genre_id
                          LEFT JOIN song_artists sa ON sa.song_id=s.id
                          LEFT JOIN artists ar ON ar.id=sa.artist_id
                          LEFT JOIN song_plays sp ON sp.song_id=s.id
                          WHERE s.status='published' AND (sa.artist_id IS NULL OR ar.status='active')
                          GROUP BY s.id ORDER BY play_count DESC, s.published_at DESC LIMIT 8")->fetchAll();
$artists = $pdo->query("SELECT * FROM artists WHERE status='active' AND verification_status='verified' ORDER BY created_at DESC LIMIT 8")->fetchAll();
if (!$artists) {
    $artists = $pdo->query("SELECT * FROM artists WHERE status='active' ORDER BY created_at DESC LIMIT 8")->fetchAll();
}
$genres = get_genres();
$artistCount = (int) $pdo->query("SELECT COUNT(*) FROM artists WHERE status='active'")->fetchColumn();
$chart = $pdo->query("SELECT * FROM charts WHERE status='published' ORDER BY created_at DESC LIMIT 1")->fetch();
$chartEntries = [];
if ($chart) {
    $stmt = $pdo->prepare("SELECT ce.*, s.*,
                                  COALESCE(GROUP_CONCAT(DISTINCT ar.name SEPARATOR ', '), s.primary_artist_name, 'Unlisted artist') artist_name,
                                  GROUP_CONCAT(DISTINCT ar.slug SEPARATOR ',') artist_slug
                           FROM chart_entries ce
                           JOIN songs s ON s.id=ce.song_id
                           LEFT JOIN song_artists sa ON sa.song_id=s.id
                           LEFT JOIN artists ar ON ar.id=sa.artist_id
                           WHERE ce.chart_id=? AND s.status='published'
                           GROUP BY ce.id
                           ORDER BY ce.rank_position LIMIT 10");
    $stmt->execute([(int) $chart['id']]);
    $chartEntries = $stmt->fetchAll();
}
include __DIR__ . '/includes/header.php';
?>
<section class="hero">
    <div class="container hero-inner">
        <div class="hero-copy">
            <p class="eyebrow"><span class="eyebrow-dot"></span> Your home for music</p>
            <h1>Discover the <span>sound of home.</span></h1>
            <p>Find your next favourite song, meet the artists behind it, and explore music from Zambia and beyond.</p>
            <div class="hero-actions">
                <a class="button" href="<?= e(site_url('music.php')) ?>">Explore music <span aria-hidden="true">&rarr;</span></a>
                <a class="button secondary" href="<?= e(site_url('artists.php')) ?>">Meet the artists</a>
            </div>
            <div class="hero-stats" aria-label="Kwetu Sounds library">
                <div><strong><?= count_published_songs() ?></strong><span>songs</span></div>
                <div><strong><?= $artistCount ?></strong><span>artists</span></div>
                <div><strong><?= count($genres) ?></strong><span>genres</span></div>
            </div>
        </div>
        <div class="hero-visual" aria-label="Kwetu Sounds music artwork">
            <div class="hero-orbit hero-orbit-one"></div>
            <div class="hero-orbit hero-orbit-two"></div>
            <div class="hero-record"><span class="record-label">KS</span></div>
            <div class="hero-art-card">
                <span class="art-card-kicker">KWETU SOUNDS</span>
                <strong>Made of<br>many sounds.</strong>
                <span class="art-card-bars" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i></span>
            </div>
            <div class="visual-note"><span class="visual-note-mark">♪</span><span><strong>Find your rhythm</strong><small>Listen local. Feel more.</small></span></div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head"><h2>Featured music</h2><a href="<?= e(site_url('music.php?sort=latest')) ?>">View music</a></div>
        <?php if ($featured): ?>
        <div class="card-grid">
            <?php foreach ($featured as $song): ?>
            <article class="music-card">
                <a href="<?= e(site_url('song.php?id=' . (int) $song['id'])) ?>"><img class="artwork" src="<?= e(asset_url($song['artwork'])) ?>" alt="<?= e($song['title']) ?> artwork"></a>
                <div class="music-card-body">
                    <h3><a href="<?= e(site_url('song.php?id=' . (int) $song['id'])) ?>"><?= e($song['title']) ?></a></h3>
                    <p class="artist-name"><?= e($song['artist_name'] ?? 'Various artists') ?></p>
                    <div class="card-actions">
                        <a class="icon-button primary" href="<?= e(site_url('song.php?id=' . (int) $song['id'])) ?>">View song</a>
                    </div>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
        <?php else: ?><div class="empty-state"><span class="empty-icon" aria-hidden="true">♪</span><strong>Good music is on its way.</strong><p>Our featured releases will show up here as artists share their music.</p><a href="<?= e(site_url('artists.php')) ?>">Get to know the artists <span aria-hidden="true">&rarr;</span></a></div><?php endif; ?>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head"><h2>Latest releases</h2><a href="<?= e(site_url('music.php?sort=latest')) ?>">See all</a></div>
        <?php if ($latest): ?>
        <div class="card-grid"><?php foreach ($latest as $song): ?>
            <article class="music-card"><a href="<?= e(site_url('song.php?id=' . (int) $song['id'])) ?>"><img class="artwork" src="<?= e(asset_url($song['artwork'])) ?>" alt="<?= e($song['title']) ?> artwork"></a><div class="music-card-body"><h3><a href="<?= e(site_url('song.php?id=' . (int) $song['id'])) ?>"><?= e($song['title']) ?></a></h3><p><?= e($song['artist_name'] ?? 'Various artists') ?></p><div class="card-actions"><a class="icon-button primary" href="<?= e(site_url('song.php?id=' . (int) $song['id'])) ?>">View song</a></div></div></article>
        <?php endforeach; ?></div>
        <?php else: ?><div class="empty-state"><span class="empty-icon" aria-hidden="true">♫</span><strong>Fresh sounds are coming.</strong><p>Check back soon for the latest releases from our artists.</p></div><?php endif; ?>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head"><h2>Trending music</h2><a href="<?= e(site_url('music.php?sort=played')) ?>">View chart</a></div>
        <?php if ($trending): ?>
        <div class="card-grid"><?php foreach ($trending as $song): ?>
            <article class="music-card"><a href="<?= e(site_url('song.php?id=' . (int) $song['id'])) ?>"><img class="artwork" src="<?= e(asset_url($song['artwork'])) ?>" alt="<?= e($song['title']) ?> artwork"></a><div class="music-card-body"><h3><a href="<?= e(site_url('song.php?id=' . (int) $song['id'])) ?>"><?= e($song['title']) ?></a></h3><p><?= e($song['artist_name'] ?? 'Various artists') ?> · <?= (int) $song['play_count'] ?> plays</p><div class="card-actions"><a class="icon-button primary" href="<?= e(site_url('song.php?id=' . (int) $song['id'])) ?>">View song</a></div></div></article>
        <?php endforeach; ?></div>
        <?php else: ?><div class="empty-state"><span class="empty-icon" aria-hidden="true">↗</span><strong>Every hit starts somewhere.</strong><p>Trending music will appear here as listeners press play.</p></div><?php endif; ?>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head"><h2>Popular artists</h2><a href="<?= e(site_url('artists.php')) ?>">Explore artists</a></div>
        <?php if ($artists): ?><div class="card-grid"><?php foreach ($artists as $artist): ?><a class="artist-card" href="<?= e(site_url('artist.php?id=' . (int) $artist['id'])) ?>"><img class="artwork" src="<?= e(asset_url($artist['profile_image'])) ?>" alt="<?= e($artist['name']) ?>"><div class="artist-card-body"><h3><?= e($artist['name']) ?></h3><?php if ($artist['verification_status'] === 'verified'): ?><span class="verified">Verified artist</span><?php endif; ?></div></a><?php endforeach; ?></div>
        <?php else: ?><div class="empty-state"><span class="empty-icon" aria-hidden="true">◎</span><strong>Meet the voices behind the music.</strong><p>Artist profiles will appear here soon.</p><a href="<?= e(site_url('artists.php')) ?>">Browse all artists <span aria-hidden="true">&rarr;</span></a></div><?php endif; ?>
    </div>
</section>

<section class="section">
    <div class="container"><div class="section-head"><h2>Music categories</h2></div><div class="genre-grid"><?php foreach ($genres as $genre): ?><a class="genre-chip" href="<?= e(site_url('music.php?genre=' . rawurlencode($genre['slug']))) ?>"><?= e($genre['name']) ?></a><?php endforeach; ?></div></div>
</section>

<section class="section">
    <div class="container"><div class="section-head"><h2>Top 10 preview</h2><a href="<?= e(site_url('top-10.php')) ?>">Full rankings</a></div>
        <?php if ($chartEntries): ?><div class="chart-preview"><?php foreach (array_slice($chartEntries, 0, 5) as $entry): ?><div class="chart-row"><span class="rank"><?= (int) $entry['rank_position'] ?></span><a href="<?= e(site_url('song.php?id=' . (int) $entry['id'])) ?>"><img src="<?= e(asset_url($entry['artwork'])) ?>" alt="<?= e($entry['title']) ?> artwork"></a><div><strong><a href="<?= e(site_url('song.php?id=' . (int) $entry['id'])) ?>"><?= e($entry['title']) ?></a></strong><br><span><?= e($entry['artist_name'] ?? 'Various artists') ?></span></div><a class="icon-button primary" href="<?= e(site_url('song.php?id=' . (int) $entry['id'])) ?>">View song</a></div><?php endforeach; ?></div>
        <?php else: ?><div class="empty-state"><span class="empty-icon" aria-hidden="true">#</span><strong>The next big thing could be here.</strong><p>Our Top 10 chart will be ready when the first chart is published.</p></div><?php endif; ?>
    </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>