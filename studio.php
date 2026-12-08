<?php
require_once __DIR__ . '/includes/functions.php';
start_secure_session();
$pageTitle = 'Studio sessions';
$errors = [];
$artistName = '';
$email = '';
$phone = '';
$sessionType = '';
$details = '';
$preferredAt = '';
$artistId = '';
$songTitle = '';
$songDuration = '';
$songFile = null;
global $pdo;
$artists = $pdo->query("SELECT id,name FROM artists WHERE status='active' ORDER BY name")->fetchAll();

if (!empty($_SESSION['studio_booking_reference'])) {
    $bookingReference = sprintf('%03d', (int) $_SESSION['studio_booking_reference']);
    unset($_SESSION['studio_booking_reference']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $artistName = trim((string) ($_POST['artist_name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $phone = trim((string) ($_POST['phone'] ?? ''));
    $sessionType = (string) ($_POST['session_type'] ?? '');
    $details = trim((string) ($_POST['details'] ?? ''));
    $preferredAt = trim((string) ($_POST['preferred_at'] ?? ''));
    $artistId = (string) ($_POST['artist_id'] ?? '');
    $songTitle = trim((string) ($_POST['song_title'] ?? ''));
    $songDuration = (string) ($_POST['duration_seconds'] ?? '');

    $allowedTypes = ['beat_making', 'recording', 'video_shoot', 'song_upload', 'other'];
    if (!verify_csrf()) {
        $errors[] = 'Your form session expired. Please reload the page and try again.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
        $errors[] = 'Enter a valid email address.';
    }
    if (strlen($phone) > 40) {
        $errors[] = 'Phone number must be 40 characters or fewer.';
    }
    if (!in_array($sessionType, $allowedTypes, true)) {
        $errors[] = 'Choose a session type.';
    }
    if (strlen($details) < 10 || strlen($details) > 4000) {
        $errors[] = 'Tell us a little more about the session (10 to 4000 characters).';
    }

    $selectedArtistId = null;
    if ($sessionType === 'song_upload') {
        $selectedArtistId = filter_var($artistId, FILTER_VALIDATE_INT);
        $artistQuery = $pdo->prepare("SELECT id,name FROM artists WHERE id=? AND status='active'");
        if ($selectedArtistId) {
            $artistQuery->execute([$selectedArtistId]);
            $selectedArtist = $artistQuery->fetch();
        } else {
            $selectedArtist = false;
        }
        if (!$selectedArtist) {
            $errors[] = 'Choose an active artist profile for the song.';
        } else {
            $artistName = $selectedArtist['name'];
        }
        if (strlen($songTitle) < 1 || strlen($songTitle) > 200) {
            $errors[] = 'Enter the song title (up to 200 characters).';
        }
        $durationValue = filter_var($songDuration, FILTER_VALIDATE_INT);
        if ($durationValue === false || $durationValue < 1 || $durationValue > 86400) {
            $errors[] = 'Enter the song duration in seconds (1 to 86400).';
        }
        if (empty($_FILES['song_file']['name'])) {
            $errors[] = 'Choose an audio file to upload.';
        }
    } elseif (strlen($artistName) < 2 || strlen($artistName) > 150) {
        $errors[] = 'Enter your artist name (2 to 150 characters).';
    } else {
        $selectedArtistId = null;
        $durationValue = null;
    }

    $preferredDateTime = null;
    if ($preferredAt !== '') {
        $parsed = DateTimeImmutable::createFromFormat('Y-m-d\TH:i', $preferredAt);
        $dateErrors = DateTimeImmutable::getLastErrors();
        if (!$parsed || ($dateErrors && ($dateErrors['warning_count'] || $dateErrors['error_count']))) {
            $errors[] = 'Choose a valid preferred date and time.';
        } elseif ($parsed <= new DateTimeImmutable()) {
            $errors[] = 'Your preferred date and time must be in the future.';
        } else {
            $preferredDateTime = $parsed->format('Y-m-d H:i:s');
        }
    }

    if (!$errors && $sessionType === 'song_upload') {
        $songFile = upload_file($_FILES['song_file'], 'uploads/studio', ['audio/mpeg', 'audio/mp4', 'audio/x-wav', 'audio/wav'], 30 * 1024 * 1024);
        if (!$songFile) {
            $errors[] = 'The audio upload failed. Use an MP3, M4A or WAV file up to 30 MB.';
        }
    }

    if (!$errors) {
        $stmt = $pdo->prepare('INSERT INTO studio_bookings (artist_id,artist_name,email,phone,session_type,details,preferred_at,song_title,song_file,duration_seconds) VALUES (?,?,?,?,?,?,?,?,?,?)');
        $stmt->execute([
            $selectedArtistId,
            $artistName,
            $email,
            $phone ?: null,
            $sessionType,
            $details,
            $preferredDateTime,
            $sessionType === 'song_upload' ? $songTitle : null,
            $songFile,
            $sessionType === 'song_upload' ? $durationValue : null,
        ]);
        $_SESSION['studio_booking_reference'] = (int) $pdo->lastInsertId();
        header('Location: ' . site_url('studio.php?submitted=1'));
        exit;
    }
}

include __DIR__ . '/includes/header.php';
$sessionTypes = [
    'beat_making' => 'Beat making / production',
    'recording' => 'Audio recording',
    'video_shoot' => 'Video shooting',
    'song_upload' => 'Song upload',
    'other' => 'Other studio session',
];
?>
<section class="studio-intro">
    <div class="container studio-intro-inner">
        <div class="studio-intro-copy">
            <p class="eyebrow"><span class="eyebrow-dot"></span> Make something great</p>
            <h1>Book time in the studio.</h1>
            <p>Tell us what you want to create. Our team will review your request and contact you to confirm an available session time.</p>
        </div>
        <form class="studio-status-lookup" method="post" action="<?= e(site_url('booking-status.php')) ?>">
            <?= csrf_field() ?>
            <p class="eyebrow">Already booked?</p>
            <h2>Track your request</h2>
            <p>Enter the reference number from your confirmation to see the latest status.</p>
            <label for="booking-reference">Booking reference</label>
            <div class="studio-status-lookup-controls">
                <input class="form-control" id="booking-reference" name="booking_reference" inputmode="numeric" pattern="[0-9]{1,20}" maxlength="20" placeholder="For example, 001" required>
                <button class="button" type="submit">Check status</button>
            </div>
        </form>
    </div>
</section>
<section class="section studio-section">
    <div class="container studio-layout">
        <form class="studio-form" method="post" enctype="multipart/form-data" action="<?= e(site_url('studio.php')) ?>">
            <h2>Tell us about your session</h2>
            <p class="form-intro">Share your details and the kind of session you need. Your booking is a request until the time is confirmed.</p>
            <?php if (!empty($bookingReference)): ?>
                <div class="alert success-alert">Request received. Your reference number is <strong>#<?= e($bookingReference) ?></strong>. <a href="<?= e(site_url('booking-status.php')) ?>">Check its status</a>. We’ll contact you using the details you provided to arrange a time.</div>
            <?php endif; ?>
            <?php foreach ($errors as $error): ?><div class="alert"><?= e($error) ?></div><?php endforeach; ?>
            <?= csrf_field() ?>
            <div class="form-grid">
                <div class="form-group">
                    <label for="artist-name">Artist / group name</label>
                    <input class="form-control" id="artist-name" name="artist_name" maxlength="150" value="<?= e($artistName) ?>" required>
                </div>
                <div class="form-group song-upload-artist" hidden>
                    <label for="song-artist">Song artist</label>
                    <select class="form-control" id="song-artist" name="artist_id" disabled>
                        <option value="">Choose artist</option>
                        <?php foreach ($artists as $artist): ?>
                            <option value="<?= (int) $artist['id'] ?>" <?= (string) $artistId === (string) $artist['id'] ? 'selected' : '' ?>><?= e($artist['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="email">Email address</label>
                    <input class="form-control" id="email" name="email" type="email" maxlength="190" value="<?= e($email) ?>" required>
                </div>
                <div class="form-group">
                    <label for="phone">Phone number <span class="optional-label">optional</span></label>
                    <input class="form-control" id="phone" name="phone" type="tel" maxlength="40" value="<?= e($phone) ?>">
                </div>
                <div class="form-group">
                    <label for="session-type">What do you need?</label>
                    <select class="form-control" id="session-type" name="session_type" required>
                        <option value="">Choose a session type</option>
                        <?php foreach ($sessionTypes as $value => $label): ?>
                            <option value="<?= e($value) ?>" <?= $sessionType === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="song-upload-fields full" hidden>
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="song-title">Song title</label>
                            <input class="form-control" id="song-title" name="song_title" maxlength="200" value="<?= e($songTitle) ?>" disabled>
                        </div>
                        <div class="form-group">
                            <label for="duration-seconds">Duration (seconds)</label>
                            <input class="form-control" id="duration-seconds" name="duration_seconds" type="number" min="1" max="86400" value="<?= e($songDuration) ?>" disabled>
                        </div>
                        <div class="form-group full">
                            <label for="song-file">Song audio file</label>
                            <input class="form-control" id="song-file" name="song_file" type="file" accept=".mp3,.m4a,.wav,audio/mpeg,audio/mp4,audio/wav" disabled>
                            <small>MP3, M4A or WAV; maximum file size 30 MB.</small>
                        </div>
                    </div>
                </div>
                <div class="form-group full">
                    <label for="preferred-at">Preferred date and time <span class="optional-label">optional</span></label>
                    <input class="form-control" id="preferred-at" name="preferred_at" type="datetime-local" value="<?= e($preferredAt) ?>">
                    <small>This is a preference only. The admin will confirm the available time.</small>
                </div>
                <div class="form-group full">
                    <label for="details">What would you like to work on?</label>
                    <textarea class="form-control" id="details" name="details" minlength="10" maxlength="4000" placeholder="Share your project, number of people attending, or any other details we should know." required><?= e($details) ?></textarea>
                </div>
            </div>
            <button class="button" type="submit">Request a session <span aria-hidden="true">&rarr;</span></button>
        </form>
        <aside class="studio-aside">
            <span class="studio-aside-icon" aria-hidden="true">KS</span>
            <h2>Your session, your sound.</h2>
            <p>From the first beat to the final take, let us know what you’re planning and we’ll get back to you with a time.</p>
            <ul>
                <li>Beat making and production</li>
                <li>Audio recording</li>
                <li>Video shooting</li>
                <li>Song upload</li>
                <li>Other creative sessions</li>
            </ul>
            <p class="studio-note">Need to change a request? Contact us and include your booking reference.</p>
        </aside>
    </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
