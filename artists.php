<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Artists';
$q = trim((string) ($_GET['q'] ?? ''));
global $pdo;
$sql = "SELECT * FROM artists WHERE status='active'";
$params = [];
if ($q !== '') {
    $sql .= ' AND name LIKE ?';
    $params[] = '%' . $q . '%';
}
$sql .= ' ORDER BY verification_status DESC, name ASC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$artists = $stmt->fetchAll();
include __DIR__ . '/includes/header.php';
?>
<div class="page-heading"><div class="container"><h1>Artists</h1><p>Discover active artists and explore their profiles and published music.</p></div></div>
<section class="section"><div class="container">
    <form class="filters" method="get" action="<?= e(site_url('artists.php')) ?>">
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search artists by name" aria-label="Search artists">
        <button class="button" type="submit">Search</button>
    </form>
    <?php if ($artists): ?><div class="card-grid"><?php foreach ($artists as $artist): ?><a class="artist-card" href="<?= e(site_url('artist.php?id=' . (int) $artist['id'])) ?>"><img class="artwork" src="<?= e(asset_url($artist['profile_image'])) ?>" alt="<?= e($artist['name']) ?>"><div class="artist-card-body"><h3><?= e($artist['name']) ?></h3><?php if ($artist['verification_status'] === 'verified'): ?><span class="verified">Verified artist</span><?php endif; ?><p><?= e($artist['location'] ?: $artist['country']) ?></p></div></a><?php endforeach; ?></div>
    <?php else: ?><div class="empty-state">No artists match this search.</div><?php endif; ?>
</div></section>
<?php include __DIR__ . '/includes/footer.php'; ?>