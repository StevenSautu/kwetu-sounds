<?php
declare(strict_types=1);

require_once __DIR__ . '/database.php';

function base_url(): string
{
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/');
    $path = rtrim(str_replace('\\', '/', dirname($script)), '/');
    if (basename($path) === 'admin') {
        $path = rtrim(dirname($path), '/');
    }
    return $path === '.' ? '' : $path;
}

function site_url(string $path = ''): string
{
    return base_url() . '/' . ltrim($path, '/');
}

function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    ini_set('session.cookie_httponly', '1');
    ini_set('session.use_only_cookies', '1');
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        ini_set('session.cookie_secure', '1');
    }
    session_start();
}

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function csrf_token(): string
{
    start_secure_session();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): bool
{
    start_secure_session();
    return isset($_POST['csrf_token'], $_SESSION['csrf_token'])
        && hash_equals((string) $_SESSION['csrf_token'], (string) $_POST['csrf_token']);
}

function settings(): array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    global $pdo;
    $rows = $pdo->query('SELECT setting_key, setting_value FROM site_settings')->fetchAll();
    $cache = [];
    foreach ($rows as $row) {
        $cache[$row['setting_key']] = $row['setting_value'];
    }
    return $cache;
}

function setting(string $key, string $fallback = ''): string
{
    $all = settings();
    return trim((string) ($all[$key] ?? $fallback)) !== '' ? (string) $all[$key] : $fallback;
}

function asset_url(?string $path): string
{
    if (!$path) {
        return site_url('assets/images/placeholder.svg');
    }
    if (preg_match('#^https?://#i', $path)) {
        return $path;
    }
    return site_url($path);
}

function slugify(string $value): string
{
    $value = strtolower(trim($value));
    $value = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value) ?: $value;
    $value = preg_replace('/[^a-z0-9]+/', '-', $value);
    return trim((string) $value, '-') ?: 'item';
}

function format_duration(?int $seconds): string
{
    if (!$seconds || $seconds < 1) {
        return '0:00';
    }
    return floor($seconds / 60) . ':' . str_pad((string) ($seconds % 60), 2, '0', STR_PAD_LEFT);
}

function format_date(?string $date, string $format = 'M j, Y'): string
{
    if (!$date) {
        return '';
    }
    $timestamp = strtotime($date);
    return $timestamp ? date($format, $timestamp) : '';
}

function get_genres(): array
{
    global $pdo;
    return $pdo->query("SELECT * FROM genres WHERE status = 'active' ORDER BY name")->fetchAll();
}

function get_published_songs(int $limit = 12, int $offset = 0, ?string $search = null, ?string $genre = null, string $sort = 'latest'): array
{
    global $pdo;
    $where = ["s.status = 'published'", "(sa.artist_id IS NULL OR a.status = 'active')"];
    $params = [];
    if ($search) {
        $where[] = '(s.title LIKE ? OR g.name LIKE ? OR COALESCE(ar.name, s.primary_artist_name) LIKE ?)';
        $params[] = $params[] = $params[] = '%' . $search . '%';
    }
    if ($genre) {
        $where[] = 'g.slug = ?';
        $params[] = $genre;
    }
    $order = 's.published_at DESC';
    if ($sort === 'played') {
        $order = '(SELECT COUNT(*) FROM song_plays sp WHERE sp.song_id = s.id) DESC';
    } elseif ($sort === 'alphabetical') {
        $order = 's.title ASC';
    }
    $sql = "SELECT s.*, g.name AS genre_name, g.slug AS genre_slug,
                   (SELECT COUNT(*) FROM song_plays sp WHERE sp.song_id = s.id) AS play_count,
                   COALESCE(GROUP_CONCAT(DISTINCT ar.name SEPARATOR ', '), s.primary_artist_name, 'Unlisted artist') AS artist_name,
                   GROUP_CONCAT(DISTINCT ar.slug SEPARATOR ',') AS artist_slugs
            FROM songs s
            LEFT JOIN genres g ON g.id = s.genre_id
            LEFT JOIN song_artists sa ON sa.song_id = s.id
            LEFT JOIN artists ar ON ar.id = sa.artist_id AND ar.status = 'active'
            LEFT JOIN artists a ON a.id = sa.artist_id
            WHERE " . implode(' AND ', $where) . "
            GROUP BY s.id
            ORDER BY $order
            LIMIT " . (int) $limit . ' OFFSET ' . (int) $offset;
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function count_published_songs(?string $search = null, ?string $genre = null): int
{
    global $pdo;
    $where = ["s.status = 'published'", "(sa.artist_id IS NULL OR ar.status = 'active')"];
    $params = [];
    if ($search) {
        $where[] = '(s.title LIKE ? OR g.name LIKE ? OR COALESCE(ar.name, s.primary_artist_name) LIKE ?)';
        $params[] = $params[] = $params[] = '%' . $search . '%';
    }
    if ($genre) {
        $where[] = 'g.slug = ?';
        $params[] = $genre;
    }
    $sql = "SELECT COUNT(DISTINCT s.id)
            FROM songs s
            LEFT JOIN genres g ON g.id = s.genre_id
            LEFT JOIN song_artists sa ON sa.song_id = s.id
            LEFT JOIN artists ar ON ar.id = sa.artist_id
            WHERE " . implode(' AND ', $where);
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return (int) $stmt->fetchColumn();
}

function paginate(int $page, int $total, int $perPage, string $baseUrl): array
{
    $pages = max(1, (int) ceil($total / $perPage));
    $page = max(1, min($page, $pages));
    $html = '';
    if ($pages > 1) {
        $html .= '<nav class="pagination" aria-label="Pagination">';
        for ($i = 1; $i <= $pages; $i++) {
            $separator = strpos($baseUrl, '?') === false ? '?' : '&';
            $html .= '<a class="' . ($i === $page ? 'active' : '') . '" href="' . e(site_url(ltrim($baseUrl, '/') . $separator . 'page=' . $i)) . '">' . $i . '</a>';
        }
        $html .= '</nav>';
    }
    return [$page, $pages, $html];
}

function is_admin(): bool
{
    start_secure_session();
    return isset($_SESSION['user']) && $_SESSION['user']['role'] === 'admin'
        && $_SESSION['user']['status'] === 'active';
}

function require_admin(): void
{
    if (!is_admin()) {
        header('Location: ' . site_url('admin/login.php'));
        exit;
    }
}

function upload_file(array $file, string $directory, array $allowedMimeTypes, int $maxBytes): ?string
{
    if (!isset($file['tmp_name'], $file['name'], $file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        return null;
    }
    if ($file['size'] > $maxBytes) {
        return null;
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    if (!in_array($mime, $allowedMimeTypes, true)) {
        return null;
    }
    $extensionMap = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'audio/mpeg' => 'mp3',
        'audio/mp4' => 'm4a',
        'audio/x-wav' => 'wav',
        'audio/wav' => 'wav',
    ];
    $extension = $extensionMap[$mime] ?? null;
    if (!$extension) {
        return null;
    }
    $targetDirectory = rtrim(__DIR__ . '/../' . ltrim($directory, '/'), '/');
    if (!is_dir($targetDirectory) && !mkdir($targetDirectory, 0755, true)) {
        return null;
    }
    $filename = bin2hex(random_bytes(16)) . '.' . $extension;
    if (!move_uploaded_file($file['tmp_name'], $targetDirectory . '/' . $filename)) {
        return null;
    }
    return ltrim($directory, '/') . '/' . $filename;
}

function upload_error_message(int $error): string
{
    switch ($error) {
        case UPLOAD_ERR_INI_SIZE:
            return 'The file exceeds the server upload limit (' . ini_get('upload_max_filesize') . ').';
        case UPLOAD_ERR_FORM_SIZE:
            return 'The file exceeds the maximum size allowed by the form.';
        case UPLOAD_ERR_PARTIAL:
            return 'The upload was interrupted. Please try again.';
        case UPLOAD_ERR_NO_TMP_DIR:
            return 'The server upload temporary folder is missing.';
        case UPLOAD_ERR_CANT_WRITE:
            return 'The server could not save the uploaded file. Check available disk space and permissions.';
        case UPLOAD_ERR_EXTENSION:
            return 'A server extension stopped the upload.';
        default:
            return 'The file could not be uploaded. Please try again.';
    }
}