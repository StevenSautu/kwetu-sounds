<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();
global $pdo;

$message = '';
$error = '';
$sessionTypes = [
    'beat_making' => 'Beat making / production',
    'recording' => 'Audio recording',
    'video_shoot' => 'Video shooting',
    'song_upload' => 'Song upload',
    'other' => 'Other studio session',
];
$statuses = [
    'requested' => 'Requested',
    'scheduled' => 'Scheduled',
    'completed' => 'Completed',
    'declined' => 'Declined',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Your form session expired. Reload the page and try again.';
    } else {
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        $status = (string) ($_POST['status'] ?? '');
        $scheduledInput = trim((string) ($_POST['scheduled_at'] ?? ''));
        $notes = trim((string) ($_POST['admin_notes'] ?? ''));
        $scheduledAt = null;
        if (!$id) {
            $error = 'Invalid booking reference.';
        } elseif (!isset($statuses[$status])) {
            $error = 'Choose a valid booking status.';
        } elseif (strlen($notes) > 4000) {
            $error = 'Admin notes must be 4000 characters or fewer.';
        } elseif ($scheduledInput !== '') {
            $parsed = DateTimeImmutable::createFromFormat('Y-m-d\TH:i', $scheduledInput);
            $dateErrors = DateTimeImmutable::getLastErrors();
            if (!$parsed || ($dateErrors && ($dateErrors['warning_count'] || $dateErrors['error_count']))) {
                $error = 'Enter a valid session date and time.';
            } else {
                $scheduledAt = $parsed->format('Y-m-d H:i:s');
            }
        }
        if (!$error && $status === 'scheduled' && !$scheduledAt) {
            $error = 'Assign a session date and time before marking this request as scheduled.';
        }
        if (!$error && $status === 'scheduled' && new DateTimeImmutable($scheduledAt) <= new DateTimeImmutable()) {
            $error = 'A scheduled session must be in the future.';
        }
        if (!$error) {
            $stmt = $pdo->prepare('UPDATE studio_bookings SET scheduled_at=?,status=?,admin_notes=? WHERE id=?');
            $stmt->execute([$scheduledAt, $status, $notes ?: null, $id]);
            $message = 'Studio booking #' . sprintf('%03d', $id) . ' updated.';
        }
    }
}

$filter = (string) ($_GET['status'] ?? '');
$query = 'SELECT * FROM studio_bookings';
$params = [];
if (isset($statuses[$filter])) {
    $query .= ' WHERE status=?';
    $params[] = $filter;
}
$query .= " ORDER BY FIELD(status,'requested','scheduled','completed','declined'), created_at DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$bookings = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Studio bookings | <?= e(setting('site_name')) ?></title>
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
        <a href="<?= e(site_url('admin/reports.php')) ?>">Reports</a>
        <a href="<?= e(site_url('admin/studio.php')) ?>" aria-current="page">Studio bookings</a>
        <a href="<?= e(site_url('admin/uploads.php')) ?>">Uploads</a>
        <a href="<?= e(site_url('admin/logout.php')) ?>">Logout</a>
    </aside>
    <main class="admin-main">
        <div class="admin-page-heading">
            <div><p class="eyebrow">Studio</p><h1>Session requests</h1><p>Review artist requests, assign an available time, then contact the artist to confirm.</p></div>
            <a class="button secondary" href="<?= e(site_url('studio.php')) ?>" target="_blank" rel="noopener">View booking form</a>
        </div>
        <?php if ($message): ?><div class="alert success-alert"><?= e($message) ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert"><?= e($error) ?></div><?php endif; ?>
        <nav class="booking-filters" aria-label="Filter bookings">
            <a class="<?= $filter === '' ? 'active' : '' ?>" href="<?= e(site_url('admin/studio.php')) ?>">All requests</a>
            <?php foreach ($statuses as $value => $label): ?>
                <a class="<?= $filter === $value ? 'active' : '' ?>" href="<?= e(site_url('admin/studio.php?status=' . $value)) ?>"><?= e($label) ?></a>
            <?php endforeach; ?>
        </nav>
        <?php if ($bookings): ?>
            <div class="booking-list">
                <?php foreach ($bookings as $booking):
                    $bookingReference = sprintf('%03d', (int) $booking['id']);
                    $bookingDate = $booking['scheduled_at'] ? date('Y-m-d\TH:i', strtotime($booking['scheduled_at'])) : '';
                    $scheduledLabel = $booking['scheduled_at'] ? date('M j, Y \a\t g:i A', strtotime($booking['scheduled_at'])) : 'Not scheduled';
                    $typeLabel = $sessionTypes[$booking['session_type']] ?? $sessionTypes['other'];
                    $emailSubject = rawurlencode('Kwetu Sounds studio session #' . $bookingReference);
                    $emailBody = rawurlencode(
                        'Hello ' . $booking['artist_name'] . ',' . "\n\n" .
                        ($booking['status'] === 'scheduled'
                            ? 'Your studio session is scheduled for ' . $scheduledLabel . '.'
                            : 'We have reviewed your studio session request. We would like to confirm this available time: ' . $scheduledLabel . '.') .
                        "\n\nBooking reference: #" . $bookingReference . "\n\nKwetu Sounds"
                    );
                ?>
                    <article class="booking-card">
                        <div class="booking-summary">
                            <div>
                                <span class="booking-reference">Request #<?= e($bookingReference) ?></span>
                                <h2><?= e($booking['artist_name']) ?></h2>
                                <p><?= e($typeLabel) ?> · Received <?= e(format_date($booking['created_at'], 'M j, Y g:i A')) ?></p>
                            </div>
                            <span class="booking-status status-<?= e($booking['status']) ?>"><?= e($statuses[$booking['status']]) ?></span>
                        </div>
                        <div class="booking-details">
                            <div><span class="detail-label">Email</span><a href="mailto:<?= e($booking['email']) ?>"><?= e($booking['email']) ?></a></div>
                            <?php if ($booking['phone']): ?><div><span class="detail-label">Phone</span><a href="tel:<?= e($booking['phone']) ?>"><?= e($booking['phone']) ?></a></div><?php endif; ?>
                            <div><span class="detail-label">Preferred time</span><span><?= $booking['preferred_at'] ? e(format_date($booking['preferred_at'], 'M j, Y g:i A')) : 'No preference given' ?></span></div>
                            <div><span class="detail-label">Scheduled time</span><strong><?= e($scheduledLabel) ?></strong></div>
                            <?php if ($booking['song_file']): ?>
                                <div>
                                    <span class="detail-label">Uploaded song</span>
                                    <strong><?= e($booking['song_title']) ?></strong>
                                    <span><?= e(format_duration((int) $booking['duration_seconds'])) ?></span>
                                    <a href="<?= e(site_url('admin/studio-file.php?id=' . (int) $booking['id'])) ?>">Download song file</a>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="booking-message"><span class="detail-label">What they want</span><p><?= nl2br(e($booking['details'])) ?></p></div>
                        <form class="booking-admin-form" method="post" action="<?= e(site_url('admin/studio.php')) ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $booking['id'] ?>">
                            <div class="form-group">
                                <label for="schedule-<?= (int) $booking['id'] ?>">Confirmed date and time</label>
                                <input class="form-control" id="schedule-<?= (int) $booking['id'] ?>" type="datetime-local" name="scheduled_at" value="<?= e($bookingDate) ?>">
                            </div>
                            <div class="form-group">
                                <label for="status-<?= (int) $booking['id'] ?>">Booking status</label>
                                <select class="form-control" id="status-<?= (int) $booking['id'] ?>" name="status">
                                    <?php foreach ($statuses as $value => $label): ?>
                                        <option value="<?= e($value) ?>" <?= $booking['status'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group booking-notes">
                                <label for="notes-<?= (int) $booking['id'] ?>">Admin notes <span class="optional-label">optional</span></label>
                                <textarea class="form-control" id="notes-<?= (int) $booking['id'] ?>" name="admin_notes" maxlength="4000"><?= e($booking['admin_notes']) ?></textarea>
                            </div>
                            <div class="booking-actions">
                                <button class="button" type="submit">Save booking</button>
                                <a class="button secondary" href="mailto:<?= e($booking['email']) ?>?subject=<?= e($emailSubject) ?>&amp;body=<?= e($emailBody) ?>">Email artist</a>
                            </div>
                        </form>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state"><span class="empty-icon" aria-hidden="true">◎</span><strong>No session requests yet.</strong><p>New requests from the public booking form will appear here.</p></div>
        <?php endif; ?>
    </main>
</div>
</body>
</html>
