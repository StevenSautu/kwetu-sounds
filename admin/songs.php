<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();
global $pdo;
$message = '';
$error = '';
$maxAudioUploadBytes = 550 * 1024 * 1024;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($_POST) && empty($_FILES) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    $error = 'The total upload exceeds the server request limit (' . ini_get('post_max_size') . ').';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Invalid or expired form token.';
    } else {
        $action = $_POST['action'] ?? '';
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        if ($action === 'delete' && $id) {
            $pdo->prepare('DELETE FROM songs WHERE id=?')->execute([$id]);
            $message = 'Song deleted.';
        } elseif (in_array($action, ['create', 'update'], true)) {
            $title = trim((string) ($_POST['title'] ?? ''));
            $slug = slugify(trim((string) ($_POST['slug'] ?? '')) ?: $title);
            $artistName = trim((string) ($_POST['artist_name'] ?? ''));
            $artistId = null;
            if ($artistName !== '') {
                $artistCheck = $pdo->prepare("SELECT id FROM artists WHERE name=? AND status='active' ORDER BY id LIMIT 1");
                $artistCheck->execute([$artistName]);
                $matchedArtistId = $artistCheck->fetchColumn();
                $artistId = $matchedArtistId ? (int) $matchedArtistId : null;
            }
            $genreId = filter_var($_POST['genre_id'] ?? null, FILTER_VALIDATE_INT);
            $releaseType = in_array($_POST['release_type'] ?? '', ['single', 'ep', 'album'], true) ? $_POST['release_type'] : 'single';
            $albumTitle = trim((string) ($_POST['album_title'] ?? ''));
            $description = trim((string) ($_POST['description'] ?? ''));
            $releaseDate = $_POST['release_date'] ?: null;
            $duration = filter_var($_POST['duration_seconds'] ?? null, FILTER_VALIDATE_INT);
            if ($duration === false || $duration < 1 || $duration > 86400) {
                $duration = null;
            }
            $status = in_array($_POST['status'] ?? '', ['draft', 'pending', 'published', 'rejected', 'archived'], true) ? $_POST['status'] : 'pending';
            $featured = isset($_POST['is_featured']) ? 1 : 0;
            $downloads = isset($_POST['allow_downloads']) ? 1 : 0;

            $bulkFiles = [];
            if (isset($_FILES['audio_files']['name']) && is_array($_FILES['audio_files']['name'])) {
                foreach ($_FILES['audio_files']['name'] as $index => $fileName) {
                    if ($fileName === '') {
                        continue;
                    }
                    $bulkFiles[] = [
                        'index' => $index,
                        'file' => [
                            'name' => $fileName,
                            'type' => $_FILES['audio_files']['type'][$index] ?? '',
                            'tmp_name' => $_FILES['audio_files']['tmp_name'][$index] ?? '',
                            'error' => $_FILES['audio_files']['error'][$index] ?? UPLOAD_ERR_NO_FILE,
                            'size' => $_FILES['audio_files']['size'][$index] ?? 0,
                        ],
                    ];
                }
            }

            $singleAudioSelected = !empty($_FILES['audio_file']['name']);
            if ($singleAudioSelected && $bulkFiles) {
                $error = 'Upload either one audio file or a batch, not both.';
            } elseif ($action === 'update' && $bulkFiles) {
                $error = 'Use Add song to upload a batch of tracks.';
            } elseif ($bulkFiles && $releaseType === 'single') {
                $error = 'Choose EP or Album as the release type for a batch upload.';
            } elseif (strlen($artistName) < 2 || strlen($artistName) > 150) {
                $error = 'Enter an artist name (2 to 150 characters).';
            } elseif (!$bulkFiles && strlen($title) < 2) {
                $error = 'Song title is required for a single track.';
            } elseif ($releaseType !== 'single' && (strlen($albumTitle) < 1 || strlen($albumTitle) > 200)) {
                $error = 'Enter the album or EP title.';
            } elseif (count($bulkFiles) > 10) {
                $error = 'Upload no more than 10 tracks in one batch.';
            } else {
                $artwork = null;
                $tracks = [];
                if (!empty($_FILES['artwork']['name'])) {
                    $artwork = upload_file($_FILES['artwork'], 'uploads/artwork', ['image/jpeg', 'image/png', 'image/webp'], 5 * 1024 * 1024);
                    if (!$artwork) $error = 'Artwork must be JPG, PNG or WebP and smaller than 5 MB.';
                }

                if (!$error && $bulkFiles) {
                    foreach ($bulkFiles as $bulkEntry) {
                        if ($bulkEntry['file']['error'] !== UPLOAD_ERR_OK) {
                            $error = upload_error_message((int) $bulkEntry['file']['error']);
                            break;
                        }
                        $trackPath = upload_file($bulkEntry['file'], 'uploads/audio', ['audio/mpeg', 'audio/mp4', 'audio/x-wav', 'audio/wav'], $maxAudioUploadBytes);
                        if (!$trackPath) {
                            $error = 'Each audio file must be MP3, M4A or WAV and no larger than 550 MB.';
                            break;
                        }
                        $trackTitle = trim(pathinfo($bulkEntry['file']['name'], PATHINFO_FILENAME));
                        $durations = $_POST['bulk_durations'] ?? [];
                        $trackDuration = filter_var($durations[$bulkEntry['index']] ?? null, FILTER_VALIDATE_INT);
                        if ($trackDuration === false || $trackDuration < 1 || $trackDuration > 86400) {
                            $trackDuration = null;
                        }
                        $tracks[] = ['title' => substr($trackTitle, 0, 200), 'audio' => $trackPath, 'duration' => $trackDuration];
                    }
                } elseif (!$error && $singleAudioSelected) {
                    if (($_FILES['audio_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                        $error = upload_error_message((int) $_FILES['audio_file']['error']);
                    } else {
                        $audio = upload_file($_FILES['audio_file'], 'uploads/audio', ['audio/mpeg', 'audio/mp4', 'audio/x-wav', 'audio/wav'], $maxAudioUploadBytes);
                        if (!$audio) {
                            $error = 'Audio must be MP3, M4A or WAV and no larger than 550 MB.';
                        } else {
                            $tracks[] = ['title' => $title, 'audio' => $audio, 'duration' => $duration];
                        }
                    }
                }

                if (!$error && $action === 'create' && !$tracks) {
                    $error = 'Choose an audio file, or select multiple tracks for an EP or album.';
                }
                if (!$error) {
                    if ($action === 'update') {
                        $existing = $pdo->prepare('SELECT artwork,audio_file,duration_seconds FROM songs WHERE id=?');
                        $existing->execute([$id]);
                        $old = $existing->fetch();
                        if (!$old) {
                            $error = 'The selected song could not be found.';
                        } else {
                            $artwork = $artwork ?: $old['artwork'];
                            if (!$tracks) {
                                $tracks[] = ['title' => $title, 'audio' => $old['audio_file'], 'duration' => $duration ?: $old['duration_seconds']];
                            } elseif (!$tracks[0]['duration']) {
                                $tracks[0]['duration'] = $old['duration_seconds'];
                            }
                        }
                    }
                    if (!$error) {
                        $pdo->beginTransaction();
                        $albumId = null;
                        if ($releaseType !== 'single') {
                            if ($artistId) {
                                $albumLookup = $pdo->prepare('SELECT id FROM albums WHERE artist_id=? AND title=? AND album_type=? LIMIT 1');
                                $albumLookup->execute([$artistId, $albumTitle, $releaseType]);
                            } else {
                                $albumLookup = $pdo->prepare('SELECT id FROM albums WHERE artist_id IS NULL AND artist_name=? AND title=? AND album_type=? LIMIT 1');
                                $albumLookup->execute([$artistName, $albumTitle, $releaseType]);
                            }
                            $albumId = $albumLookup->fetchColumn();
                            if (!$albumId) {
                                $albumSlug = slugify($albumTitle . '-' . $artistName . '-' . $releaseType . '-' . bin2hex(random_bytes(4)));
                                $albumStatus = $status === 'published' ? 'published' : 'draft';
                                $albumInsert = $pdo->prepare('INSERT INTO albums (artist_id,artist_name,title,slug,release_date,album_type,status,artwork) VALUES (?,?,?,?,?,?,?,?)');
                                $albumInsert->execute([$artistId, $artistName, $albumTitle, $albumSlug, $releaseDate, $releaseType, $albumStatus, $artwork]);
                                $albumId = (int) $pdo->lastInsertId();
                            } elseif ($artwork) {
                                $pdo->prepare('UPDATE albums SET artwork=? WHERE id=? AND artwork IS NULL')->execute([$artwork, $albumId]);
                            }
                        }
                        if ($action === 'create') {
                            $publishedAt = $status === 'published' ? date('Y-m-d H:i:s') : null;
                            $stmt = $pdo->prepare('INSERT INTO songs (album_id,genre_id,primary_artist_name,title,slug,description,artwork,audio_file,duration_seconds,release_date,is_featured,allow_downloads,status,published_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
                            foreach ($tracks as $track) {
                                $trackSlug = $bulkFiles
                                    ? slugify($track['title'] . '-' . bin2hex(random_bytes(4)))
                                    : $slug;
                                $storedArtistName = $artistId ? null : $artistName;
                                $stmt->execute([$albumId ?: null, $genreId ?: null, $storedArtistName, $track['title'], $trackSlug, $description, $artwork, $track['audio'], $track['duration'], $releaseDate, $featured, $downloads, $status, $publishedAt]);
                                $songId = (int) $pdo->lastInsertId();
                                if ($artistId) {
                                    $pdo->prepare('INSERT INTO song_artists (song_id,artist_id,credit_role) VALUES (?,?,?)')->execute([$songId, $artistId, 'primary']);
                                }
                            }
                            $releaseLabel = $releaseType === 'ep' ? 'EP' : 'album';
                            $message = $bulkFiles
                                ? count($tracks) . (count($tracks) === 1 ? ' track added to ' : ' tracks added to ') . $releaseLabel . ' "' . $albumTitle . '".'
                                : 'Song created.';
                        } else {
                            $publishedAt = $status === 'published' ? date('Y-m-d H:i:s') : null;
                            $stmt = $pdo->prepare('UPDATE songs SET album_id=?,genre_id=?,primary_artist_name=?,title=?,slug=?,description=?,artwork=?,audio_file=?,duration_seconds=?,release_date=?,is_featured=?,allow_downloads=?,status=?,published_at=? WHERE id=?');
                            $stmt->execute([$albumId ?: null, $genreId ?: null, $artistId ? null : $artistName, $title, $slug, $description, $artwork, $tracks[0]['audio'], $tracks[0]['duration'], $releaseDate, $featured, $downloads, $status, $publishedAt, $id]);
                            $pdo->prepare('DELETE FROM song_artists WHERE song_id=?')->execute([$id]);
                            if ($artistId) {
                                $pdo->prepare('INSERT INTO song_artists (song_id,artist_id,credit_role) VALUES (?,?,?)')->execute([$id, $artistId, 'primary']);
                            }
                            $message = 'Song updated.';
                        }
                        $pdo->commit();
                    }
                }

                if ($error) {
                    foreach ($tracks as $track) {
                        if (!empty($track['audio'])) {
                            $path = __DIR__ . '/../' . $track['audio'];
                            if (is_file($path) && !unlink($path)) {
                                error_log('Kwetu Sounds could not remove a rejected song upload: ' . $path);
                            }
                        }
                    }
                    if ($artwork) {
                        $path = __DIR__ . '/../' . $artwork;
                        if (is_file($path) && !unlink($path)) {
                            error_log('Kwetu Sounds could not remove rejected artwork upload: ' . $path);
                        }
                    }
                }
            }
        } elseif ($action === 'status' && $id) {
            $status = in_array($_POST['status'] ?? '', ['draft', 'pending', 'published', 'rejected', 'archived'], true) ? $_POST['status'] : 'pending';
            $publishedAt = $status === 'published' ? date('Y-m-d H:i:s') : null;
            $pdo->prepare('UPDATE songs SET status=?,published_at=? WHERE id=?')->execute([$status, $publishedAt, $id]);
            $message = 'Song status updated.';
        }
    }
}
$edit = null;
if (!empty($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT s.*, sa.artist_id, COALESCE(ar.name,s.primary_artist_name) AS artist_name, a.title AS album_title, a.album_type AS release_type FROM songs s LEFT JOIN song_artists sa ON sa.song_id=s.id AND sa.credit_role="primary" LEFT JOIN artists ar ON ar.id=sa.artist_id LEFT JOIN albums a ON a.id=s.album_id WHERE s.id=?');
    $stmt->execute([(int) $_GET['edit']]);
    $edit = $stmt->fetch();
}
$genres = get_genres();
$songs = $pdo->query("SELECT s.*, g.name genre_name, COALESCE(GROUP_CONCAT(ar.name SEPARATOR ', '),s.primary_artist_name,'Unlisted artist') artist_name FROM songs s LEFT JOIN genres g ON g.id=s.genre_id LEFT JOIN song_artists sa ON sa.song_id=s.id LEFT JOIN artists ar ON ar.id=sa.artist_id GROUP BY s.id ORDER BY s.created_at DESC")->fetchAll();
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Manage songs | <?= e(setting('site_name')) ?></title><link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet"><link rel="stylesheet" href="<?= e(site_url('assets/css/variables.css?v=20261207-1')) ?>"><link rel="stylesheet" href="<?= e(site_url('assets/css/style.css?v=20261209-1')) ?>"></head><body><div class="admin-shell"><aside class="admin-sidebar"><a class="brand" href="<?= e(site_url('admin/index.php')) ?>"><span class="brand-mark">KS</span><span>Admin</span></a><a href="<?= e(site_url('admin/index.php')) ?>">Dashboard</a><a href="<?= e(site_url('admin/artists.php')) ?>">Artists</a><a href="<?= e(site_url('admin/songs.php')) ?>" aria-current="page">Songs</a><a href="<?= e(site_url('admin/reports.php')) ?>">Reports</a><a href="<?= e(site_url('admin/studio.php')) ?>">Studio bookings</a><a href="<?= e(site_url('admin/uploads.php')) ?>">Uploads</a><a href="<?= e(site_url('admin/logout.php')) ?>">Logout</a></aside><main class="admin-main"><h1>Songs</h1><?php if ($message): ?><div class="alert"><?= e($message) ?></div><?php endif; ?><?php if ($error): ?><div class="alert"><?= e($error) ?></div><?php endif; ?>
<form class="admin-form" id="admin-song-form" data-action="<?= $edit ? 'update' : 'create' ?>" method="post" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="action" value="<?= $edit ? 'update' : 'create' ?>"><?php if ($edit): ?><input type="hidden" name="id" value="<?= (int) $edit['id'] ?>"><?php endif; ?><div class="form-grid"><div class="form-group single-title-field"><label for="song-title">Track title</label><input class="form-control" id="song-title" name="title" value="<?= e($edit['title'] ?? '') ?>" required></div><div class="form-group"><label>Slug (optional)</label><input class="form-control" name="slug" value="<?= e($edit['slug'] ?? '') ?>"></div><div class="form-group"><label for="song-artist-name">Artist name</label><input class="form-control" id="song-artist-name" name="artist_name" maxlength="150" value="<?= e($edit['artist_name'] ?? '') ?>" required><small>Enter any artist name. If it matches an active profile, the song will link to it automatically.</small></div><div class="form-group"><label>Genre</label><select class="form-control" name="genre_id"><option value="">Select genre</option><?php foreach ($genres as $genre): ?><option value="<?= (int) $genre['id'] ?>" <?= ($edit['genre_id'] ?? 0) == $genre['id'] ? 'selected' : '' ?>><?= e($genre['name']) ?></option><?php endforeach; ?></select></div><div class="form-group"><label for="release-type">Release type</label><select class="form-control" id="release-type" name="release_type"><option value="single" <?= ($edit['release_type'] ?? 'single') === 'single' ? 'selected' : '' ?>>Single</option><option value="ep" <?= ($edit['release_type'] ?? '') === 'ep' ? 'selected' : '' ?>>EP</option><option value="album" <?= ($edit['release_type'] ?? '') === 'album' ? 'selected' : '' ?>>Album</option></select><small>Choose whether this track is a standalone single or part of an EP or album.</small></div><div class="form-group album-title-field" <?= empty($edit['album_title']) ? 'hidden' : '' ?>><label for="album-title">EP / album title</label><input class="form-control" id="album-title" name="album_title" maxlength="200" value="<?= e($edit['album_title'] ?? '') ?>" <?= empty($edit['album_title']) ? 'disabled' : 'required' ?>><small>Tracks with the same artist, title, and release type are grouped together.</small></div><div class="form-group"><label>Status</label><select class="form-control" name="status"><option value="draft" <?= ($edit['status'] ?? '') === 'draft' ? 'selected' : '' ?>>Draft</option><option value="pending" <?= ($edit['status'] ?? '') === 'pending' ? 'selected' : '' ?>>Pending</option><option value="published" <?= ($edit['status'] ?? '') === 'published' || !$edit ? 'selected' : '' ?>>Published</option><option value="rejected" <?= ($edit['status'] ?? '') === 'rejected' ? 'selected' : '' ?>>Rejected</option><option value="archived" <?= ($edit['status'] ?? '') === 'archived' ? 'selected' : '' ?>>Archived</option></select></div><div class="form-group"><label>Release date</label><input class="form-control" type="date" name="release_date" value="<?= e($edit['release_date'] ?? '') ?>"></div><input type="hidden" id="song-duration-seconds" name="duration_seconds" value="<?= e((string) ($edit['duration_seconds'] ?? '')) ?>"><div class="form-group"><span class="field-label">Track length</span><small id="song-duration-hint"><?= !empty($edit['duration_seconds']) ? 'Saved duration: ' . e(format_duration((int) $edit['duration_seconds'])) : 'Duration will be detected automatically when you choose an audio file.' ?></small></div><div class="form-group full"><label>Description</label><textarea class="form-control" name="description"><?= e($edit['description'] ?? '') ?></textarea></div><div class="form-group"><label>Artwork</label><input type="file" name="artwork" accept="image/jpeg,image/png,image/webp"></div><div class="form-group single-audio-field"><label>Audio file <?= $edit ? '(leave blank to keep)' : '' ?></label><input id="song-audio-file" type="file" name="audio_file" accept="audio/mpeg,audio/mp4,audio/wav"></div><div class="form-group full bulk-track-field" hidden><label for="bulk-audio-files">Upload multiple tracks</label><input class="form-control" id="bulk-audio-files" type="file" name="audio_files[]" accept="audio/mpeg,audio/mp4,audio/wav" multiple disabled><small>Select up to 10 audio files. Each filename will be used as its track title; each track will use the selected artist, genre and release settings.</small><small id="bulk-upload-status">Choose EP or Album to enable batch uploads.</small><div id="bulk-duration-fields"></div></div><div class="form-group full"><label><input type="checkbox" name="is_featured" <?= !empty($edit['is_featured']) ? 'checked' : '' ?>> Featured song</label> <label><input type="checkbox" name="allow_downloads" <?= empty($edit) || !empty($edit['allow_downloads']) ? 'checked' : '' ?>> Allow downloads</label></div></div><button class="button" type="submit"><?= $edit ? 'Save changes' : 'Add song' ?></button><?php if ($edit): ?> <a class="button secondary" href="<?= e(site_url('admin/songs.php')) ?>">Cancel</a><?php endif; ?></form>
<div class="admin-table-wrap" style="margin-top:24px"><table class="admin-table"><thead><tr><th>Title</th><th>Artist</th><th>Genre</th><th>Status</th><th>Actions</th></tr></thead><tbody><?php foreach ($songs as $song): ?><tr><td><?= e($song['title']) ?></td><td><?= e($song['artist_name'] ?: 'Unassigned') ?></td><td><?= e($song['genre_name'] ?: '—') ?></td><td><?= e($song['status']) ?></td><td><a class="button secondary" href="?edit=<?= (int) $song['id'] ?>">Edit</a><form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $song['id'] ?>"><button class="icon-button" type="submit" onclick="return confirm('Delete this song?')">Delete</button></form></td></tr><?php endforeach; ?></tbody></table></div>
</main></div><script src="<?= e(site_url('assets/js/main.js?v=20261204-3')) ?>"></script></body></html>