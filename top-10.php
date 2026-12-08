<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Top 10';
global $pdo;
$charts = $pdo->query("SELECT * FROM charts WHERE status='published' ORDER BY created_at DESC")->fetchAll();
$selectedId = (int) ($_GET['chart'] ?? ($charts[0]['id'] ?? 0));
$chart = null;
$entries = [];
if ($selectedId) {
    $stmt = $pdo->prepare("SELECT * FROM charts WHERE id=? AND status='published'");
    $stmt->execute([$selectedId]);
    $chart = $stmt->fetch();
}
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
                           ORDER BY ce.rank_position ASC");
    $stmt->execute([$selectedId]);
    $entries = $stmt->fetchAll();
}
$chartPeriod = '';
if ($chart) {
    if ($chart['start_date'] && $chart['end_date']) {
        $chartPeriod = format_date($chart['start_date']) . ' to ' . format_date($chart['end_date']);
    } elseif ($chart['start_date']) {
        $chartPeriod = 'Starting ' . format_date($chart['start_date']);
    } elseif ($chart['end_date']) {
        $chartPeriod = 'Through ' . format_date($chart['end_date']);
    } else {
        $chartPeriod = 'Published ' . format_date($chart['created_at']);
    }
}
include __DIR__ . '/includes/header.php';
?>
<section class="top10-hero">
    <div class="container top10-hero-inner">
        <div class="top10-hero-copy">
            <p class="eyebrow"><span class="eyebrow-dot"></span> Kwetu Sounds charts</p>
            <h1>Top 10</h1>
            <p>Discover the songs listeners are putting on repeat. Explore the latest rankings and open any song for more details.</p>
        </div>
        <div class="top10-current-chart">
            <span class="top10-card-label">Currently viewing</span>
            <strong><?= $chart ? e($chart['title']) : 'Charts are on the way' ?></strong>
            <?php if ($chart): ?>
                <span><?= e($chartPeriod) ?></span>
                <div class="top10-chart-count"><strong><?= count($entries) ?></strong><span><?= count($entries) === 1 ? 'song ranked' : 'songs ranked' ?></span></div>
            <?php else: ?>
                <span>The latest published chart will appear here.</span>
            <?php endif; ?>
        </div>
    </div>
</section>
<section class="section top10-section">
    <div class="container">
        <div class="top10-toolbar">
            <div>
                <p class="eyebrow">The rankings</p>
                <h2>Chart positions</h2>
            </div>
            <?php if ($charts): ?>
                <form class="top10-chart-picker" method="get" action="<?= e(site_url('top-10.php')) ?>">
                    <label for="chart">Choose a chart</label>
                    <select id="chart" name="chart" onchange="this.form.submit()">
                        <?php foreach ($charts as $item): ?>
                            <?php
                            $chartLabel = $item['title'] . ' · ' . ucfirst(str_replace('_', ' ', $item['chart_type']));
                            $chartLabel .= ' · ' . format_date($item['start_date'] ?: $item['created_at']);
                            $chartLabel .= ' · ' . date('g:i A', strtotime($item['created_at']));
                            ?>
                            <option value="<?= (int) $item['id'] ?>" <?= (int) $item['id'] === $selectedId ? 'selected' : '' ?>><?= e($chartLabel) ?></option>
                        <?php endforeach; ?>
                    </select>
                </form>
            <?php endif; ?>
        </div>
        <?php if ($entries): ?>
            <div class="top10-list">
                <?php foreach ($entries as $entry): ?>
                    <article class="top10-row">
                        <span class="top10-rank rank-<?= (int) $entry['rank_position'] ?>" aria-label="Position <?= (int) $entry['rank_position'] ?>"><?= sprintf('%02d', (int) $entry['rank_position']) ?></span>
                        <a class="top10-artwork" href="<?= e(site_url('song.php?id=' . (int) $entry['id'])) ?>" aria-label="View <?= e($entry['title']) ?>">
                            <img src="<?= e(asset_url($entry['artwork'])) ?>" alt="<?= e($entry['title']) ?> artwork">
                        </a>
                        <div class="top10-song-info">
                            <strong><a href="<?= e(site_url('song.php?id=' . (int) $entry['id'])) ?>"><?= e($entry['title']) ?></a></strong>
                            <span><?= e($entry['artist_name'] ?? 'Various artists') ?></span>
                        </div>
                        <a class="icon-button primary top10-song-link" href="<?= e(site_url('song.php?id=' . (int) $entry['id'])) ?>">View song</a>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state top10-empty-state">
                <span class="empty-icon" aria-hidden="true">10</span>
                <strong>No published Top 10 chart yet.</strong>
                <p>The latest rankings will appear here as soon as a chart is published.</p>
                <a href="<?= e(site_url('music.php')) ?>">Explore the music library <span aria-hidden="true">&rarr;</span></a>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>