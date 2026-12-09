<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();
global $pdo;
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Invalid or expired form token.';
    } else {
        $action = $_POST['action'] ?? '';
        if ($action === 'delete_file') {
            $relative = str_replace('\\', '/', (string) ($_POST['file'] ?? ''));
            $allowedPrefixes = ['uploads/artwork/', 'uploads/artists/', 'uploads/audio/'];
            $allowed = false;
            foreach ($allowedPrefixes as $prefix) {
                if (strpos($relative, $prefix) === 0) $allowed = true;
            }
            $file = realpath(__DIR__ . '/../' . $relative);
            $root = realpath(__DIR__ . '/../uploads');
            if ($allowed && $file && $root && strpos($file, $root) === 0 && is_file($file)) {
                unlink($file);
                $message = 'Uploaded file deleted.';
            } else {
                $error = 'The selected file could not be deleted.';
            }
        } elseif ($action === 'save_chart') {
            $title = trim((string) ($_POST['title'] ?? ''));
            $type = in_array($_POST['chart_type'] ?? '', ['weekly', 'monthly', 'all_time'], true) ? $_POST['chart_type'] : 'weekly';
            $status = in_array($_POST['status'] ?? '', ['draft', 'published', 'archived'], true) ? $_POST['status'] : 'draft';
            $start = $_POST['start_date'] ?: null;
            $end = $_POST['end_date'] ?: null;
            $chartId = filter_var($_POST['chart_id'] ?? null, FILTER_VALIDATE_INT);
            if (strlen($title) < 2) {
                $error = 'Chart title is required.';
            } else {
                $songIds = [];
                $selectedSongs = [];
                for ($rank = 1; $rank <= 10; $rank++) {
                    $songId = filter_var($_POST['song_' . $rank] ?? null, FILTER_VALIDATE_INT);
                    if ($songId) {
                        if (isset($songIds[$songId])) {
                            $error = 'A song can only appear once in a chart.';
                            break;
                        }
                        $songIds[$songId] = true;
                        $selectedSongs[$rank] = $songId;
                    }
                }
                if (!$error) {
                    if ($chartId) {
                        $stmt = $pdo->prepare('UPDATE charts SET title=?,chart_type=?,start_date=?,end_date=?,status=? WHERE id=?');
                        $stmt->execute([$title, $type, $start, $end, $status, $chartId]);
                    } else {
                        $stmt = $pdo->prepare('INSERT INTO charts (title,chart_type,start_date,end_date,status) VALUES (?,?,?,?,?)');
                        $stmt->execute([$title, $type, $start, $end, $status]);
                        $chartId = (int) $pdo->lastInsertId();
                    }
                    $pdo->prepare('DELETE FROM chart_entries WHERE chart_id=?')->execute([$chartId]);
                    foreach ($selectedSongs as $rank => $songId) {
                        $pdo->prepare('INSERT INTO chart_entries (chart_id,song_id,rank_position) VALUES (?,?,?)')->execute([$chartId, $songId, $rank]);
                    }
                    $message = 'Chart saved.';
                }
            }
        }
    }
}
$files = [];
$directories = ['uploads/artwork', 'uploads/artists', 'uploads/audio'];
foreach ($directories as $directory) {
    $path = __DIR__ . '/../' . $directory;
    if (is_dir($path)) {
        foreach (glob($path . '/*') as $file) {
            if (is_file($file)) $files[] = str_replace('\\', '/', $directory . '/' . basename($file));
        }
    }
}
$charts = $pdo->query('SELECT * FROM charts ORDER BY created_at DESC')->fetchAll();
$selectedChart = null;
$chartEntries = [];
$chartId = (int) ($_GET['chart'] ?? ($charts[0]['id'] ?? 0));
if ($chartId) {
    $stmt = $pdo->prepare('SELECT * FROM charts WHERE id=?');
    $stmt->execute([$chartId]);
    $selectedChart = $stmt->fetch();
    $stmt = $pdo->prepare('SELECT * FROM chart_entries WHERE chart_id=? ORDER BY rank_position');
    $stmt->execute([$chartId]);
    $chartEntries = $stmt->fetchAll();
}
$songs = $pdo->query("SELECT id,title FROM songs WHERE status='published' ORDER BY title")->fetchAll();
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Uploads and charts | <?= e(setting('site_name')) ?></title><link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet"><link rel="stylesheet" href="<?= e(site_url('assets/css/variables.css?v=20261207-1')) ?>"><link rel="stylesheet" href="<?= e(site_url('assets/css/style.css?v=20261209-1')) ?>"></head><body><div class="admin-shell"><aside class="admin-sidebar"><a class="brand" href="<?= e(site_url('admin/index.php')) ?>"><span class="brand-mark">KS</span><span>Admin</span></a><a href="<?= e(site_url('admin/index.php')) ?>">Dashboard</a><a href="<?= e(site_url('admin/artists.php')) ?>">Artists</a><a href="<?= e(site_url('admin/songs.php')) ?>">Songs</a><a href="<?= e(site_url('admin/reports.php')) ?>">Reports</a><a href="<?= e(site_url('admin/studio.php')) ?>">Studio bookings</a><a href="<?= e(site_url('admin/uploads.php')) ?>" aria-current="page">Uploads</a><a href="<?= e(site_url('admin/logout.php')) ?>">Logout</a></aside><main class="admin-main"><h1>Uploads and charts</h1><?php if ($message): ?><div class="alert"><?= e($message) ?></div><?php endif; ?><?php if ($error): ?><div class="alert"><?= e($error) ?></div><?php endif; ?>
<h2>Top 10 chart</h2><form class="filters" method="get" action="<?= e(site_url('admin/uploads.php')) ?>"><select name="chart" onchange="this.form.submit()"><option value="">New chart</option><?php foreach ($charts as $chart): ?><option value="<?= (int) $chart['id'] ?>" <?= (int) $chart['id'] === $chartId ? 'selected' : '' ?>><?= e($chart['title']) ?></option><?php endforeach; ?></select></form>
<form class="admin-form" method="post"><?= csrf_field() ?><input type="hidden" name="action" value="save_chart"><?php if ($selectedChart): ?><input type="hidden" name="chart_id" value="<?= (int) $selectedChart['id'] ?>"><?php endif; ?><div class="form-grid"><div class="form-group"><label>Chart title</label><input class="form-control" name="title" value="<?= e($selectedChart['title'] ?? '') ?>" required></div><div class="form-group"><label>Chart type</label><select class="form-control" name="chart_type"><option value="weekly">Weekly</option><option value="monthly" <?= ($selectedChart['chart_type'] ?? '') === 'monthly' ? 'selected' : '' ?>>Monthly</option><option value="all_time" <?= ($selectedChart['chart_type'] ?? '') === 'all_time' ? 'selected' : '' ?>>All time</option></select></div><div class="form-group"><label>Start date</label><input class="form-control" type="date" name="start_date" value="<?= e($selectedChart['start_date'] ?? '') ?>"></div><div class="form-group"><label>End date</label><input class="form-control" type="date" name="end_date" value="<?= e($selectedChart['end_date'] ?? '') ?>"></div><div class="form-group full"><label>Status</label><select class="form-control" name="status"><option value="draft">Draft</option><option value="published" <?= ($selectedChart['status'] ?? '') === 'published' ? 'selected' : '' ?>>Published</option><option value="archived" <?= ($selectedChart['status'] ?? '') === 'archived' ? 'selected' : '' ?>>Archived</option></select></div><?php $entryMap=[]; foreach($chartEntries as $entry){$entryMap[(int)$entry['rank_position']]=(int)$entry['song_id'];} for($rank=1;$rank<=10;$rank++): ?><div class="form-group"><label>Position <?= $rank ?></label><select class="form-control" name="song_<?= $rank ?>"><option value="">Empty</option><?php foreach($songs as $song): ?><option value="<?= (int)$song['id'] ?>" <?= ($entryMap[$rank] ?? 0)===$song['id']?'selected':'' ?>><?= e($song['title']) ?></option><?php endforeach; ?></select></div><?php endfor; ?></div><button class="button" type="submit">Save chart</button></form>
<h2 style="margin-top:24px">Uploaded files</h2><div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>File</th><th>Action</th></tr></thead><tbody><?php foreach ($files as $file): ?><tr><td><?= e($file) ?></td><td><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="delete_file"><input type="hidden" name="file" value="<?= e($file) ?>"><button class="icon-button" type="submit" onclick="return confirm('Delete this file?')">Delete</button></form></td></tr><?php endforeach; ?></tbody></table></div></main></div></body></html>