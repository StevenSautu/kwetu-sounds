<?php
require_once __DIR__ . '/includes/functions.php';
start_secure_session();
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    http_response_code(400);
    exit;
}
global $pdo;
$stmt = $pdo->prepare("SELECT id FROM songs WHERE id=? AND status='published'");
$stmt->execute([$id]);
if (!$stmt->fetch()) {
    http_response_code(404);
    exit;
}
$stmt = $pdo->prepare('INSERT INTO song_plays (song_id, user_id) VALUES (?, ?)');
$stmt->execute([$id, $_SESSION['user']['id'] ?? null]);
header('Content-Type: application/json');
echo json_encode(['success' => true]);
