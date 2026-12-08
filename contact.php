<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Contact';
$success = '';
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'Your session has expired. Please try again.';
    } else {
        $name = trim((string) ($_POST['name'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $subject = trim((string) ($_POST['subject'] ?? ''));
        $message = trim((string) ($_POST['message'] ?? ''));
        if (strlen($name) < 2) $errors[] = 'Enter your name.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
        if (strlen($subject) < 2) $errors[] = 'Enter a subject.';
        if (strlen($message) < 10) $errors[] = 'Enter a message of at least 10 characters.';
        if (!$errors) {
            global $pdo;
            $stmt = $pdo->prepare('INSERT INTO contact_messages (name,email,subject,message) VALUES (?,?,?,?)');
            $stmt->execute([$name, $email, $subject, $message]);
            $success = 'Your message has been sent.';
            $name = $email = $subject = $message = '';
        }
    }
}
include __DIR__ . '/includes/header.php';
?>
<div class="page-heading"><div class="container"><h1>Contact Kwetu Sounds</h1><p>Send a website enquiry or feedback.</p></div></div>
<section class="section"><div class="container"><form class="admin-form" method="post" action="<?= e(site_url('contact.php')) ?>"><?= csrf_field() ?><?php if ($success): ?><div class="alert"><?= e($success) ?></div><?php endif; ?><?php foreach ($errors as $error): ?><div class="alert"><?= e($error) ?></div><?php endforeach; ?><div class="form-grid"><div class="form-group"><label for="name">Name</label><input class="form-control" id="name" name="name" value="<?= e($name ?? '') ?>" required></div><div class="form-group"><label for="email">Email</label><input class="form-control" id="email" name="email" type="email" value="<?= e($email ?? '') ?>" required></div><div class="form-group full"><label for="subject">Subject</label><input class="form-control" id="subject" name="subject" value="<?= e($subject ?? '') ?>" required></div><div class="form-group full"><label for="message">Message</label><textarea class="form-control" id="message" name="message" required><?= e($message ?? '') ?></textarea></div></div><button class="button" type="submit">Send message</button></form></div></section>
<?php include __DIR__ . '/includes/footer.php'; ?>
