<?php
require_once __DIR__ . '/../includes/functions.php';
start_secure_session();
$error = '';
if (is_admin()) {
    header('Location: ' . site_url('admin/index.php'));
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Your session has expired. Please try again.';
    } else {
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        global $pdo;
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email=? AND role=?');
        $stmt->execute([$email, 'admin']);
        $user = $stmt->fetch();
        if ($user && $user['status'] === 'active' && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = ['id' => (int) $user['id'], 'name' => $user['name'], 'email' => $user['email'], 'role' => $user['role'], 'status' => $user['status']];
            $pdo->prepare('UPDATE users SET last_login_at=CURRENT_TIMESTAMP WHERE id=?')->execute([(int) $user['id']]);
            header('Location: ' . site_url('admin/index.php'));
            exit;
        }
        $error = 'Invalid administrator credentials.';
    }
}
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Admin login | <?= e(setting('site_name', 'Kwetu Sounds')) ?></title><link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet"><link rel="stylesheet" href="<?= e(site_url('assets/css/variables.css?v=20261207-1')) ?>"><link rel="stylesheet" href="<?= e(site_url('assets/css/style.css?v=20261209-1')) ?>"></head>
<body class="login-page"><form class="login-box" method="post"><?= csrf_field() ?><h1>Administrator login</h1><?php if ($error): ?><div class="alert"><?= e($error) ?></div><?php endif; ?><div class="form-group"><label for="email">Email</label><input class="form-control" id="email" name="email" type="email" required></div><div class="form-group"><label for="password">Password</label><input class="form-control" id="password" name="password" type="password" required></div><button class="button" type="submit">Sign in</button></form></body></html>
