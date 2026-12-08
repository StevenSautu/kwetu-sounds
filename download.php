<?php
require_once __DIR__ . '/includes/functions.php';
start_secure_session();
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    http_response_code(400);
    exit('Invalid download request.');
}
global $pdo;
$stmt = $pdo->prepare("SELECT * FROM songs WHERE id=? AND status='published' AND allow_downloads=1");
$stmt->execute([$id]);
$song = $stmt->fetch();
if (!$song) {
    http_response_code(404);
    exit('This song is not available for download.');
}
$file = __DIR__ . '/' . ltrim($song['audio_file'], '/');
if (!is_file($file)) {
    http_response_code(404);
    exit('The audio file could not be found.');
}
$extension = strtolower(pathinfo($song['audio_file'], PATHINFO_EXTENSION));
if (!in_array($extension, ['mp3', 'm4a', 'wav'], true)) {
    http_response_code(500);
    exit('The audio file has an unsupported format.');
}
$title = str_replace(['/', '\\'], '-', (string) $song['title']);
$title = preg_replace('/[\x00-\x1F\x7F]/', '', $title);
$title = trim((string) $title, " .\t\n\r\0\x0B");
if ($title === '') {
    $title = 'song';
}
$downloadName = $title . '.' . $extension;
$asciiTitle = preg_replace('/[^A-Za-z0-9_-]+/', '-', $title);
$asciiTitle = trim((string) $asciiTitle, '-_');
$asciiName = ($asciiTitle !== '' ? $asciiTitle : 'song') . '.' . $extension;
$stmt = $pdo->prepare('INSERT INTO downloads (song_id, user_id) VALUES (?, ?)');
$stmt->execute([$id, $_SESSION['user']['id'] ?? null]);
header('Content-Description: File Transfer');
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . $asciiName . '"; filename*=UTF-8\'\'' . rawurlencode($downloadName));
header('Content-Length: ' . filesize($file));
header('X-Content-Type-Options: nosniff');
readfile($file);
