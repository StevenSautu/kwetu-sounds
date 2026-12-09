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
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        if ($action === 'delete' && $id) {
            $pdo->prepare('DELETE FROM artists WHERE id=?')->execute([$id]);
            $message = 'Artist deleted.';
        } elseif ($action === 'status' && $id) {
            $status = $_POST['status'] === 'active' ? 'active' : 'inactive';
            $pdo->prepare('UPDATE artists SET status=? WHERE id=?')->execute([$status, $id]);
            $message = 'Artist status updated.';
        } elseif ($action === 'verify' && $id) {
            $verification = in_array($_POST['verification_status'] ?? '', ['pending', 'verified', 'rejected'], true) ? $_POST['verification_status'] : 'pending';
            $pdo->prepare('UPDATE artists SET verification_status=? WHERE id=?')->execute([$verification, $id]);
            $message = 'Verification status updated.';
        } elseif (in_array($action, ['create', 'update'], true)) {
            $name = trim((string) ($_POST['name'] ?? ''));
            $slug = slugify(trim((string) ($_POST['slug'] ?? '')) ?: $name);
            $biography = trim((string) ($_POST['biography'] ?? ''));
            $location = trim((string) ($_POST['location'] ?? ''));
            $country = trim((string) ($_POST['country'] ?? 'Zambia'));
            $status = $_POST['status'] === 'active' ? 'active' : 'inactive';
            $verification = in_array($_POST['verification_status'] ?? '', ['pending', 'verified', 'rejected'], true) ? $_POST['verification_status'] : 'pending';
            if (strlen($name) < 2) {
                $error = 'Artist name is required.';
            } else {
                $profileImage = null;
                $coverImage = null;
                if (!empty($_FILES['profile_image']['name'])) {
                    $profileImage = upload_file($_FILES['profile_image'], 'uploads/artists', ['image/jpeg', 'image/png', 'image/webp'], 4 * 1024 * 1024);
                    if (!$profileImage) $error = 'Profile image must be JPG, PNG or WebP and smaller than 4 MB.';
                }
                if (!$error && !empty($_FILES['cover_image']['name'])) {
                    $coverImage = upload_file($_FILES['cover_image'], 'uploads/artists', ['image/jpeg', 'image/png', 'image/webp'], 6 * 1024 * 1024);
                    if (!$coverImage) $error = 'Cover image must be JPG, PNG or WebP and smaller than 6 MB.';
                }
                if (!$error) {
                    if ($action === 'create') {
                        $stmt = $pdo->prepare('INSERT INTO artists (name,slug,biography,profile_image,cover_image,location,country,verification_status,status) VALUES (?,?,?,?,?,?,?,?,?)');
                        $stmt->execute([$name, $slug, $biography, $profileImage, $coverImage, $location, $country, $verification, $status]);
                        $message = 'Artist created.';
                    } elseif ($id) {
                        $existing = $pdo->prepare('SELECT profile_image,cover_image FROM artists WHERE id=?');
                        $existing->execute([$id]);
                        $old = $existing->fetch();
                        $profileImage = $profileImage ?: ($old['profile_image'] ?? null);
                        $coverImage = $coverImage ?: ($old['cover_image'] ?? null);
                        $stmt = $pdo->prepare('UPDATE artists SET name=?,slug=?,biography=?,profile_image=?,cover_image=?,location=?,country=?,verification_status=?,status=? WHERE id=?');
                        $stmt->execute([$name, $slug, $biography, $profileImage, $coverImage, $location, $country, $verification, $status, $id]);
                        $message = 'Artist updated.';
                    }
                }
            }
        }
    }
}
$edit = null;
if (!empty($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM artists WHERE id=?');
    $stmt->execute([(int) $_GET['edit']]);
    $edit = $stmt->fetch();
}
$artists = $pdo->query('SELECT * FROM artists ORDER BY created_at DESC')->fetchAll();
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Manage artists | <?= e(setting('site_name')) ?></title><link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet"><link rel="stylesheet" href="<?= e(site_url('assets/css/variables.css?v=20261207-1')) ?>"><link rel="stylesheet" href="<?= e(site_url('assets/css/style.css?v=20261209-1')) ?>"></head><body><div class="admin-shell"><aside class="admin-sidebar"><a class="brand" href="<?= e(site_url('admin/index.php')) ?>"><span class="brand-mark">KS</span><span>Admin</span></a><a href="<?= e(site_url('admin/index.php')) ?>">Dashboard</a><a href="<?= e(site_url('admin/artists.php')) ?>" aria-current="page">Artists</a><a href="<?= e(site_url('admin/songs.php')) ?>">Songs</a><a href="<?= e(site_url('admin/reports.php')) ?>">Reports</a><a href="<?= e(site_url('admin/studio.php')) ?>">Studio bookings</a><a href="<?= e(site_url('admin/uploads.php')) ?>">Uploads</a><a href="<?= e(site_url('admin/logout.php')) ?>">Logout</a></aside><main class="admin-main"><h1>Artists</h1><?php if ($message): ?><div class="alert"><?= e($message) ?></div><?php endif; ?><?php if ($error): ?><div class="alert"><?= e($error) ?></div><?php endif; ?>
<form class="admin-form" method="post" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="action" value="<?= $edit ? 'update' : 'create' ?>"><?php if ($edit): ?><input type="hidden" name="id" value="<?= (int) $edit['id'] ?>"><?php endif; ?><div class="form-grid"><div class="form-group"><label>Name</label><input class="form-control" name="name" value="<?= e($edit['name'] ?? '') ?>" required></div><div class="form-group"><label>Slug (optional)</label><input class="form-control" name="slug" value="<?= e($edit['slug'] ?? '') ?>"></div><div class="form-group"><label>Location</label><input class="form-control" name="location" value="<?= e($edit['location'] ?? '') ?>"></div><div class="form-group"><label>Country</label><input class="form-control" name="country" value="<?= e($edit['country'] ?? 'Zambia') ?>"></div><div class="form-group"><label>Status</label><select class="form-control" name="status"><option value="active">Active</option><option value="inactive" <?= ($edit['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option></select></div><div class="form-group"><label>Verification</label><select class="form-control" name="verification_status"><option value="pending">Pending</option><option value="verified" <?= ($edit['verification_status'] ?? '') === 'verified' ? 'selected' : '' ?>>Verified</option><option value="rejected" <?= ($edit['verification_status'] ?? '') === 'rejected' ? 'selected' : '' ?>>Rejected</option></select></div><div class="form-group full"><label>Biography</label><textarea class="form-control" name="biography"><?= e($edit['biography'] ?? '') ?></textarea></div><div class="form-group"><label>Profile image</label><input type="file" name="profile_image" accept="image/jpeg,image/png,image/webp"></div><div class="form-group"><label>Cover image</label><input type="file" name="cover_image" accept="image/jpeg,image/png,image/webp"></div></div><button class="button" type="submit"><?= $edit ? 'Save changes' : 'Add artist' ?></button><?php if ($edit): ?> <a class="button secondary" href="<?= e(site_url('admin/artists.php')) ?>">Cancel</a><?php endif; ?></form>
<div class="admin-table-wrap" style="margin-top:24px"><table class="admin-table"><thead><tr><th>Artist</th><th>Status</th><th>Verification</th><th>Actions</th></tr></thead><tbody><?php foreach ($artists as $artist): ?><tr><td><?= e($artist['name']) ?></td><td><?= e($artist['status']) ?></td><td><?= e($artist['verification_status']) ?></td><td><a class="button secondary" href="?edit=<?= (int) $artist['id'] ?>">Edit</a><form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $artist['id'] ?>"><button class="icon-button" type="submit" onclick="return confirm('Delete this artist?')">Delete</button></form></td></tr><?php endforeach; ?></tbody></table></div>
</main></div></body></html>