<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Booking status';
$error = '';
$booking = null;
$referenceInput = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $referenceInput = trim((string) ($_POST['booking_reference'] ?? ''));
    if (!verify_csrf()) {
        $error = 'Your form session expired. Reload the page and try again.';
    } elseif (!preg_match('/^\d{1,20}$/', $referenceInput)) {
        $error = 'Enter the numeric booking reference shown after submitting your request.';
    } else {
        $referenceId = ltrim($referenceInput, '0');
        if ($referenceId === '') {
            $referenceId = '0';
        }
        global $pdo;
        $stmt = $pdo->prepare('SELECT id,session_type,status,scheduled_at,created_at FROM studio_bookings WHERE id=?');
        $stmt->execute([$referenceId]);
        $booking = $stmt->fetch();
        if (!$booking) {
            $error = 'No booking was found with that reference number.';
        }
    }
}

$statuses = [
    'requested' => 'Requested',
    'scheduled' => 'Scheduled',
    'completed' => 'Completed',
    'declined' => 'Declined',
];
$sessionTypes = [
    'beat_making' => 'Beat making / production',
    'recording' => 'Audio recording',
    'video_shoot' => 'Video shooting',
    'song_upload' => 'Song upload',
    'other' => 'Other studio session',
];
include __DIR__ . '/includes/header.php';
?>
<div class="page-heading"><div class="container"><h1>Check booking status</h1><p>Enter the reference number shown when you submitted your studio booking request.</p></div></div>
<section class="section"><div class="container booking-status-page">
    <form class="studio-form" method="post" action="<?= e(site_url('booking-status.php')) ?>">
        <?= csrf_field() ?>
        <div class="form-group">
            <label for="booking-reference">Booking reference</label>
            <input class="form-control" id="booking-reference" name="booking_reference" inputmode="numeric" pattern="[0-9]{1,20}" maxlength="20" placeholder="For example, 001" value="<?= e($referenceInput) ?>" required>
            <small>Enter the number with or without leading zeros.</small>
        </div>
        <button class="button" type="submit">Check status</button>
    </form>
    <?php if ($error): ?><div class="alert" role="alert"><?= e($error) ?></div><?php endif; ?>
    <?php if ($booking): ?>
        <article class="booking-status-result">
            <div class="booking-summary">
                <div>
                    <span class="booking-reference">Booking #<?= e(sprintf('%03d', (int) $booking['id'])) ?></span>
                    <h2><?= e($sessionTypes[$booking['session_type']] ?? 'Studio session') ?></h2>
                </div>
                <span class="booking-status status-<?= e($booking['status']) ?>"><?= e($statuses[$booking['status']] ?? 'Unknown') ?></span>
            </div>
            <p>Request received <?= e(format_date($booking['created_at'], 'M j, Y')) ?>.</p>
            <?php if ($booking['status'] === 'scheduled' && $booking['scheduled_at']): ?>
                <p><strong>Scheduled for:</strong> <?= e(format_date($booking['scheduled_at'], 'M j, Y g:i A')) ?></p>
            <?php elseif ($booking['status'] === 'requested'): ?>
                <p>The team is reviewing your request and will contact you to arrange a time.</p>
            <?php elseif ($booking['status'] === 'declined'): ?>
                <p>The team will contact you using the details you provided.</p>
            <?php endif; ?>
        </article>
    <?php endif; ?>
    <p class="booking-status-back"><a href="<?= e(site_url('studio.php')) ?>">Return to studio bookings</a></p>
</div></section>
<?php include __DIR__ . '/includes/footer.php'; ?>
