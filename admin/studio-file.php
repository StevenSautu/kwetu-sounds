<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    http_response_code(400);
    exit('Invalid file request.');
}

global $pdo;
$stmt = $pdo->prepare("SELECT song_title,song_file FROM studio_bookings WHERE id=? AND session_type='song_upload'");
$stmt->execute([$id]);
$booking = $stmt->fetch();
if (!$booking || !$booking['song_file']) {
    http_response_code(404);
    exit('The submitted song file was not found.');
}

$file = realpath(__DIR__ . '/../' . $booking['song_file']);
$uploadRoot = realpath(__DIR__ . '/../uploads/studio');
if (!$file || !$uploadRoot || strpos($file, $uploadRoot . DIRECTORY_SEPARATOR) !== 0 || !is_file($file)) {
    http_response_code(404);
    exit('The submitted song file was not found.');
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($file);
$allowedTypes = ['audio/mpeg', 'audio/mp4', 'audio/x-wav', 'audio/wav'];
if (!in_array($mime, $allowedTypes, true)) {
    http_response_code(415);
    exit('The submitted file type is not supported.');
}

$extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
$downloadName = preg_replace('/[^A-Za-z0-9._-]/', '-', $booking['song_title']) . '.' . $extension;
header('Content-Type: ' . $mime);
header('Content-Disposition: attachment; filename="' . $downloadName . '"');
header('Content-Length: ' . filesize($file));
header('X-Content-Type-Options: nosniff');
readfile($file);
