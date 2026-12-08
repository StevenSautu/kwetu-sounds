<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Music';
$q = trim((string) ($_GET['q'] ?? ''));
$genre = trim((string) ($_GET['genre'] ?? ''));
$sort = in_array($_GET['sort'] ?? '', ['latest', 'played', 'alphabetical'], true) ? $_GET['sort'] : 'latest';
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 12;
$total = count_published_songs($q !== '' ? $q : null, $genre !== '' ? $genre : null);
[$page, $pages, $pagination] = paginate($page, $total, $perPage, '/music.php?' . http_build_query(array_filter(['q' => $q, 'genre' => $genre, 'sort' => $sort])));
$songs = get_published_songs($perPage, ($page - 1) * $perPage, $q !== '' ? $q : null, $genre !== '' ? $genre : null, $sort);
$genres = get_genres();
include __DIR__ . '/includes/header.php';
?>
<div class="page-heading"><div class="container"><h1>Music library</h1><p>Search, filter and listen to published music.</p></div></div>
<section class="section"><div class="container">
    <div class="filters">
        <form method="get" action="<?= e(site_url('music.php')) ?>">
            <input type="search" name="q" value="<?= e($q) ?>" placeholder="Song, artist or genre" aria-label="Search music">
            <select name="genre" aria-label="Genre"><option value="">All genres</option><?php foreach ($genres as $item): ?><option value="<?= e($item['slug']) ?>" <?= $genre === $item['slug'] ? 'selected' : '' ?>><?= e($item['name']) ?></option><?php endforeach; ?></select>
            <select name="sort" aria-label="Sort music"><option value="latest" <?= $sort === 'latest' ? 'selected' : '' ?>>Latest releases</option><option value="played" <?= $sort === 'played' ? 'selected' : '' ?>>Most played</option><option value="alphabetical" <?= $sort === 'alphabetical' ? 'selected' : '' ?>>Alphabetical</option></select>
            <button class="button" type="submit">Apply</button>
        </form>
    </div>
    <div class="filters"><a class="genre-link <?= $genre === '' ? 'active' : '' ?>" href="<?= e(site_url('music.php')) ?>">All</a><?php foreach ($genres as $item): ?><a class="genre-link <?= $genre === $item['slug'] ? 'active' : '' ?>" href="<?= e(site_url('music.php?genre=' . rawurlencode($item['slug']))) ?>"><?= e($item['name']) ?></a><?php endforeach; ?></div>
    <?php if ($songs): ?><div class="song-table"><?php foreach ($songs as $song): ?><div class="song-row"><a href="<?= e(site_url('song.php?id=' . (int) $song['id'])) ?>"><img src="<?= e(asset_url($song['artwork'])) ?>" alt="<?= e($song['title']) ?> artwork"></a><div><strong><a href="<?= e(site_url('song.php?id=' . (int) $song['id'])) ?>"><?= e($song['title']) ?></a></strong><br><span><?= e($song['artist_name'] ?? 'Various artists') ?></span></div><span class="hide-mobile"><?= e($song['genre_name'] ?: 'Music') ?><br><?= e(format_date($song['release_date'])) ?></span><span class="hide-mobile"><?= e(format_duration((int) $song['duration_seconds'])) ?></span><a class="icon-button primary" href="<?= e(site_url('song.php?id=' . (int) $song['id'])) ?>">View song</a></div><?php endforeach; ?></div><?= $pagination ?>
    <?php else: ?><div class="empty-state">No published music matches your filters.</div><?php endif; ?>
</div></section>
<?php include __DIR__ . '/includes/footer.php'; ?>