
CREATE DATABASE IF NOT EXISTS kwetu_sounds
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE kwetu_sounds;

CREATE TABLE users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'artist') NOT NULL DEFAULT 'artist',
    status ENUM('active', 'inactive', 'suspended') NOT NULL DEFAULT 'active',
    email_verified_at DATETIME NULL,
    last_login_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE artists (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NULL UNIQUE,
    name VARCHAR(150) NOT NULL,
    slug VARCHAR(180) NOT NULL UNIQUE,
    biography TEXT NULL,
    profile_image VARCHAR(255) NULL,
    cover_image VARCHAR(255) NULL,
    location VARCHAR(150) NULL,
    country VARCHAR(100) DEFAULT 'Zambia',
    verification_status ENUM('pending', 'verified', 'rejected') NOT NULL DEFAULT 'pending',
    status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_artist_user
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE artist_social_links (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    artist_id BIGINT UNSIGNED NOT NULL,
    platform VARCHAR(50) NOT NULL,
    url VARCHAR(500) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_social_artist
        FOREIGN KEY (artist_id) REFERENCES artists(id)
        ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE genres (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    slug VARCHAR(120) NOT NULL UNIQUE,
    description TEXT NULL,
    status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE albums (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    artist_id BIGINT UNSIGNED NULL,
    artist_name VARCHAR(150) NULL,
    title VARCHAR(200) NOT NULL,
    slug VARCHAR(220) NOT NULL UNIQUE,
    description TEXT NULL,
    artwork VARCHAR(255) NULL,
    release_date DATE NULL,
    album_type ENUM('album', 'ep') NOT NULL DEFAULT 'album',
    status ENUM('draft', 'published', 'archived') NOT NULL DEFAULT 'draft',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_album_artist
        FOREIGN KEY (artist_id) REFERENCES artists(id)
        ON DELETE SET NULL,

    INDEX idx_album_artist (artist_id),
    INDEX idx_album_status (status)
) ENGINE=InnoDB;

CREATE TABLE songs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    album_id BIGINT UNSIGNED NULL,
    genre_id BIGINT UNSIGNED NULL,
    primary_artist_name VARCHAR(150) NULL,
    title VARCHAR(200) NOT NULL,
    slug VARCHAR(220) NOT NULL UNIQUE,
    description TEXT NULL,
    artwork VARCHAR(255) NULL,
    audio_file VARCHAR(500) NOT NULL,
    duration_seconds INT UNSIGNED NULL,
    release_date DATE NULL,
    lyrics LONGTEXT NULL,
    is_featured BOOLEAN NOT NULL DEFAULT FALSE,
    allow_downloads BOOLEAN NOT NULL DEFAULT TRUE,
    status ENUM('draft', 'pending', 'published', 'rejected', 'archived')
        NOT NULL DEFAULT 'pending',
    published_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_song_album
        FOREIGN KEY (album_id) REFERENCES albums(id)
        ON DELETE SET NULL,

    CONSTRAINT fk_song_genre
        FOREIGN KEY (genre_id) REFERENCES genres(id)
        ON DELETE SET NULL,

    INDEX idx_song_title (title),
    INDEX idx_song_status (status),
    INDEX idx_song_release (release_date),
    INDEX idx_song_featured (is_featured),
    INDEX idx_song_album (album_id),
    INDEX idx_song_genre (genre_id)
) ENGINE=InnoDB;

CREATE TABLE song_artists (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    song_id BIGINT UNSIGNED NOT NULL,
    artist_id BIGINT UNSIGNED NOT NULL,
    credit_role ENUM('primary', 'featured') NOT NULL DEFAULT 'primary',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_song_artist_song
        FOREIGN KEY (song_id) REFERENCES songs(id)
        ON DELETE CASCADE,

    CONSTRAINT fk_song_artist_artist
        FOREIGN KEY (artist_id) REFERENCES artists(id)
        ON DELETE CASCADE,

    UNIQUE KEY unique_song_artist (song_id, artist_id),
    INDEX idx_song_artist_artist (artist_id)
) ENGINE=InnoDB;

CREATE TABLE charts (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    chart_type ENUM('weekly', 'monthly', 'all_time') NOT NULL DEFAULT 'weekly',
    start_date DATE NULL,
    end_date DATE NULL,
    status ENUM('draft', 'published', 'archived') NOT NULL DEFAULT 'draft',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_chart_status (status),
    INDEX idx_chart_dates (start_date, end_date)
) ENGINE=InnoDB;

CREATE TABLE chart_entries (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    chart_id BIGINT UNSIGNED NOT NULL,
    song_id BIGINT UNSIGNED NOT NULL,
    rank_position TINYINT UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_chart_entry_chart
        FOREIGN KEY (chart_id) REFERENCES charts(id)
        ON DELETE CASCADE,

    CONSTRAINT fk_chart_entry_song
        FOREIGN KEY (song_id) REFERENCES songs(id)
        ON DELETE CASCADE,

    UNIQUE KEY unique_chart_position (chart_id, rank_position),
    UNIQUE KEY unique_chart_song (chart_id, song_id)
) ENGINE=InnoDB;

CREATE TABLE playlists (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    title VARCHAR(150) NOT NULL,
    description TEXT NULL,
    artwork VARCHAR(255) NULL,
    visibility ENUM('public', 'private') NOT NULL DEFAULT 'public',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_playlist_user
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE playlist_songs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    playlist_id BIGINT UNSIGNED NOT NULL,
    song_id BIGINT UNSIGNED NOT NULL,
    position INT UNSIGNED NOT NULL DEFAULT 0,
    added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_playlist_song_playlist
        FOREIGN KEY (playlist_id) REFERENCES playlists(id)
        ON DELETE CASCADE,

    CONSTRAINT fk_playlist_song_song
        FOREIGN KEY (song_id) REFERENCES songs(id)
        ON DELETE CASCADE,

    UNIQUE KEY unique_playlist_song (playlist_id, song_id)
) ENGINE=InnoDB;

CREATE TABLE song_plays (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    song_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NULL,
    played_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_play_song
        FOREIGN KEY (song_id) REFERENCES songs(id)
        ON DELETE CASCADE,

    CONSTRAINT fk_play_user
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE SET NULL,

    INDEX idx_play_song (song_id),
    INDEX idx_play_date (played_at)
) ENGINE=InnoDB;

CREATE TABLE downloads (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    song_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NULL,
    downloaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_download_song
        FOREIGN KEY (song_id) REFERENCES songs(id)
        ON DELETE CASCADE,

    CONSTRAINT fk_download_user
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE SET NULL,

    INDEX idx_download_song (song_id),
    INDEX idx_download_date (downloaded_at)
) ENGINE=InnoDB;

CREATE TABLE contact_messages (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(190) NOT NULL,
    subject VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    status ENUM('unread', 'read', 'replied', 'archived')
        NOT NULL DEFAULT 'unread',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_message_status (status)
) ENGINE=InnoDB;

CREATE TABLE site_settings (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(150) NOT NULL UNIQUE,
    setting_value TEXT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO genres (name, slug, description) VALUES
('Gospel', 'gospel', 'Gospel and Christian music'),
('Hip Hop', 'hip-hop', 'Hip hop music'),
('R&B', 'rnb', 'Rhythm and blues'),
('Afrobeats', 'afrobeats', 'Afrobeats music'),
('Dancehall', 'dancehall', 'Dancehall music'),
('Zambian Traditional', 'zambian-traditional', 'Traditional Zambian music'),
('Pop', 'pop', 'Pop music'),
('Reggae', 'reggae', 'Reggae music'),
('Other', 'other', 'Other music genres');

INSERT INTO site_settings (setting_key, setting_value) VALUES
('site_name', 'Kwetu Sounds'),
('site_description', 'Discover music, explore artists and enjoy the sound of home.'),
('site_email', ''),
('site_phone', ''),
('site_location', 'Zambia'),
('facebook_url', ''),
('instagram_url', ''),
('tiktok_url', ''),
('youtube_url', '');

INSERT INTO users (name, email, password, role, status)
VALUES ('Kwetu Administrator', 'admin@kwetusounds.local',
        '$2y$10$OarpTJ5kyRgHDp/sQIYFNeuZkHigzao3VcPY5N4xnyoivkiiDZbwa',
        'admin', 'active');

CREATE TABLE IF NOT EXISTS studio_bookings (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    artist_id BIGINT UNSIGNED NULL,
    artist_name VARCHAR(150) NOT NULL,
    email VARCHAR(190) NOT NULL,
    phone VARCHAR(40) NULL,
    session_type ENUM('beat_making', 'recording', 'video_shoot', 'song_upload', 'other') NOT NULL,
    details TEXT NOT NULL,
    preferred_at DATETIME NULL,
    scheduled_at DATETIME NULL,
    song_title VARCHAR(200) NULL,
    song_file VARCHAR(500) NULL,
    duration_seconds INT UNSIGNED NULL,
    status ENUM('requested', 'scheduled', 'completed', 'declined') NOT NULL DEFAULT 'requested',
    admin_notes TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_studio_booking_artist
        FOREIGN KEY (artist_id) REFERENCES artists(id)
        ON DELETE SET NULL,
    INDEX idx_studio_booking_status (status),
    INDEX idx_studio_booking_schedule (scheduled_at)
) ENGINE=InnoDB;

-- Local testing data. Demo artist accounts use the password: KwetuDemo123!
INSERT INTO genres (name, slug, description, status)
VALUES ('Demo Inactive Genre', 'demo-inactive-genre', 'Inactive sample genre for testing admin filters.', 'inactive');

INSERT INTO users (name, email, password, role, status, email_verified_at, last_login_at) VALUES
('Amina Demo', 'amina.demo@example.com', '$2y$10$C/0czQQ2NB73ouD.zyONfOEYwmIbtE2Jjaj5F6YCxC771eg27xSxO', 'artist', 'active', NOW(), DATE_SUB(NOW(), INTERVAL 2 DAY)),
('Benson Demo', 'benson.demo@example.com', '$2y$10$C/0czQQ2NB73ouD.zyONfOEYwmIbtE2Jjaj5F6YCxC771eg27xSxO', 'artist', 'active', NOW(), NULL),
('Chipo Demo', 'chipo.demo@example.com', '$2y$10$C/0czQQ2NB73ouD.zyONfOEYwmIbtE2Jjaj5F6YCxC771eg27xSxO', 'artist', 'inactive', NULL, NULL),
('Suspended Demo', 'suspended.demo@example.com', '$2y$10$C/0czQQ2NB73ouD.zyONfOEYwmIbtE2Jjaj5F6YCxC771eg27xSxO', 'artist', 'suspended', NULL, NULL);

SET @amina_user_id = (SELECT id FROM users WHERE email = 'amina.demo@example.com');
SET @benson_user_id = (SELECT id FROM users WHERE email = 'benson.demo@example.com');
SET @chipo_user_id = (SELECT id FROM users WHERE email = 'chipo.demo@example.com');

INSERT INTO artists (user_id, name, slug, biography, profile_image, cover_image, location, country, verification_status, status) VALUES
(@amina_user_id, 'Amina Demo', 'amina-demo', 'A fictional singer-songwriter profile for testing artist pages and music credits.', 'assets/images/placeholder.svg', 'assets/images/placeholder.svg', 'Lusaka', 'Zambia', 'verified', 'active'),
(@benson_user_id, 'Benson Demo', 'benson-demo', 'A fictional producer profile for testing artist pages and production credits.', 'assets/images/placeholder.svg', 'assets/images/placeholder.svg', 'Ndola', 'Zambia', 'pending', 'active'),
(@chipo_user_id, 'Chipo Demo', 'chipo-demo', 'An inactive sample profile for testing artist visibility and moderation.', 'assets/images/placeholder.svg', 'assets/images/placeholder.svg', 'Kitwe', 'Zambia', 'rejected', 'inactive'),
(NULL, 'Kafue Demo Collective', 'kafue-demo-collective', 'A fictional group profile used to test unlinked artist records.', 'assets/images/placeholder.svg', 'assets/images/placeholder.svg', 'Livingstone', 'Zambia', 'verified', 'active');

SET @amina_artist_id = (SELECT id FROM artists WHERE slug = 'amina-demo');
SET @benson_artist_id = (SELECT id FROM artists WHERE slug = 'benson-demo');
SET @chipo_artist_id = (SELECT id FROM artists WHERE slug = 'chipo-demo');
SET @collective_artist_id = (SELECT id FROM artists WHERE slug = 'kafue-demo-collective');

INSERT INTO artist_social_links (artist_id, platform, url) VALUES
(@amina_artist_id, 'Instagram', 'https://example.com/amina-demo'),
(@amina_artist_id, 'YouTube', 'https://example.com/amina-demo-video'),
(@benson_artist_id, 'TikTok', 'https://example.com/benson-demo'),
(@collective_artist_id, 'Facebook', 'https://example.com/kafue-demo');

INSERT INTO albums (artist_id, artist_name, title, slug, description, artwork, release_date, album_type, status) VALUES
(@amina_artist_id, 'Amina Demo', 'Sample Skies', 'sample-skies', 'A fictional demo EP for exercising album pages and release metadata.', 'assets/images/placeholder.svg', DATE_SUB(CURDATE(), INTERVAL 30 DAY), 'ep', 'published'),
(@benson_artist_id, 'Benson Demo', 'Practice Room', 'practice-room', 'A fictional demo album for testing music catalog relationships.', 'assets/images/placeholder.svg', DATE_SUB(CURDATE(), INTERVAL 15 DAY), 'album', 'published'),
(@collective_artist_id, 'Kafue Demo Collective', 'Unreleased Tests', 'unreleased-tests', 'A draft release used to test unpublished album data.', 'assets/images/placeholder.svg', NULL, 'album', 'draft'),
(@collective_artist_id, 'Kafue Demo Collective', 'Archived Tests', 'archived-tests', 'An archived sample release for testing album status filters.', 'assets/images/placeholder.svg', DATE_SUB(CURDATE(), INTERVAL 120 DAY), 'ep', 'archived');

SET @sample_skies_album_id = (SELECT id FROM albums WHERE slug = 'sample-skies');
SET @practice_room_album_id = (SELECT id FROM albums WHERE slug = 'practice-room');
SET @unreleased_album_id = (SELECT id FROM albums WHERE slug = 'unreleased-tests');

INSERT INTO songs (album_id, genre_id, primary_artist_name, title, slug, description, artwork, audio_file, duration_seconds, release_date, lyrics, is_featured, allow_downloads, status, published_at) VALUES
(@sample_skies_album_id, (SELECT id FROM genres WHERE slug = 'afrobeats'), 'Amina Demo', 'Morning Light', 'demo-morning-light', 'A fictional Afrobeats demo track. The included audio is a generated test tone, not a commercial recording.', 'assets/images/placeholder.svg', 'uploads/audio/kwetu-demo-tone.wav', 8, DATE_SUB(CURDATE(), INTERVAL 25 DAY), 'Demo lyrics: the morning brings a brand-new day.', 1, 1, 'published', DATE_SUB(NOW(), INTERVAL 25 DAY)),
(@sample_skies_album_id, (SELECT id FROM genres WHERE slug = 'rnb'), 'Amina Demo', 'Quiet Streets', 'demo-quiet-streets', 'A fictional R&B demo track for testing song details and playback.', 'assets/images/placeholder.svg', 'uploads/audio/kwetu-demo-tone.wav', 8, DATE_SUB(CURDATE(), INTERVAL 23 DAY), 'Demo lyrics: quiet streets and open skies.', 1, 1, 'published', DATE_SUB(NOW(), INTERVAL 23 DAY)),
(@sample_skies_album_id, (SELECT id FROM genres WHERE slug = 'gospel'), 'Amina Demo', 'Grace Notes', 'demo-grace-notes', 'A fictional gospel demo track with sample description and lyrics.', 'assets/images/placeholder.svg', 'uploads/audio/kwetu-demo-tone.wav', 8, DATE_SUB(CURDATE(), INTERVAL 20 DAY), 'Demo lyrics: a song of hope and grace.', 0, 1, 'published', DATE_SUB(NOW(), INTERVAL 20 DAY)),
(@sample_skies_album_id, (SELECT id FROM genres WHERE slug = 'pop'), 'Amina Demo', 'Paper Moon', 'demo-paper-moon', 'A fictional pop demo track for testing genre filters.', 'assets/images/placeholder.svg', 'uploads/audio/kwetu-demo-tone.wav', 8, DATE_SUB(CURDATE(), INTERVAL 18 DAY), 'Demo lyrics: dancing underneath a paper moon.', 0, 0, 'published', DATE_SUB(NOW(), INTERVAL 18 DAY)),
(@practice_room_album_id, (SELECT id FROM genres WHERE slug = 'hip-hop'), 'Benson Demo', 'Home Ground', 'demo-home-ground', 'A fictional hip hop demo track for testing downloads and chart placement.', 'assets/images/placeholder.svg', 'uploads/audio/kwetu-demo-tone.wav', 8, DATE_SUB(CURDATE(), INTERVAL 14 DAY), 'Demo lyrics: every road leads back home.', 1, 1, 'published', DATE_SUB(NOW(), INTERVAL 14 DAY)),
(@practice_room_album_id, (SELECT id FROM genres WHERE slug = 'dancehall'), 'Benson Demo', 'Blue Hour', 'demo-blue-hour', 'A fictional dancehall demo track with a featured artist credit.', 'assets/images/placeholder.svg', 'uploads/audio/kwetu-demo-tone.wav', 8, DATE_SUB(CURDATE(), INTERVAL 12 DAY), 'Demo lyrics: meet me at the blue hour.', 0, 1, 'published', DATE_SUB(NOW(), INTERVAL 12 DAY)),
(@practice_room_album_id, (SELECT id FROM genres WHERE slug = 'reggae'), 'Benson Demo', 'River Walk', 'demo-river-walk', 'A fictional reggae demo track for testing artist and album pages.', 'assets/images/placeholder.svg', 'uploads/audio/kwetu-demo-tone.wav', 8, DATE_SUB(CURDATE(), INTERVAL 10 DAY), 'Demo lyrics: let the river carry every worry away.', 0, 1, 'published', DATE_SUB(NOW(), INTERVAL 10 DAY)),
(@practice_room_album_id, (SELECT id FROM genres WHERE slug = 'zambian-traditional'), 'Kafue Demo Collective', 'Drum Circle', 'demo-drum-circle', 'A fictional traditional music demo track for testing the genre directory.', 'assets/images/placeholder.svg', 'uploads/audio/kwetu-demo-tone.wav', 8, DATE_SUB(CURDATE(), INTERVAL 8 DAY), 'Demo lyrics: a shared rhythm brings us together.', 0, 1, 'published', DATE_SUB(NOW(), INTERVAL 8 DAY)),
(@practice_room_album_id, (SELECT id FROM genres WHERE slug = 'afrobeats'), 'Kafue Demo Collective', 'Copper Sun', 'demo-copper-sun', 'A fictional Afrobeats demo track with a collective artist credit.', 'assets/images/placeholder.svg', 'uploads/audio/kwetu-demo-tone.wav', 8, DATE_SUB(CURDATE(), INTERVAL 6 DAY), 'Demo lyrics: copper sun rising over the hills.', 1, 1, 'published', DATE_SUB(NOW(), INTERVAL 6 DAY)),
(@practice_room_album_id, (SELECT id FROM genres WHERE slug = 'other'), 'Benson Demo', 'Last Rehearsal', 'demo-last-rehearsal', 'A fictional instrumental demo track. Downloads are disabled to exercise that setting.', 'assets/images/placeholder.svg', 'uploads/audio/kwetu-demo-tone.wav', 8, DATE_SUB(CURDATE(), INTERVAL 4 DAY), 'Instrumental demo; no lyrics.', 0, 0, 'published', DATE_SUB(NOW(), INTERVAL 4 DAY)),
(@unreleased_album_id, (SELECT id FROM genres WHERE slug = 'pop'), 'Kafue Demo Collective', 'Pending Release', 'demo-pending-release', 'Unpublished sample song for testing admin moderation.', 'assets/images/placeholder.svg', 'uploads/audio/kwetu-demo-tone.wav', 8, NULL, 'Not yet released.', 0, 1, 'pending', NULL),
(NULL, (SELECT id FROM genres WHERE slug = 'hip-hop'), 'Chipo Demo', 'Draft Verse', 'demo-draft-verse', 'Draft sample song for testing status filters in the admin area.', 'assets/images/placeholder.svg', 'uploads/audio/kwetu-demo-tone.wav', 8, NULL, NULL, 0, 1, 'draft', NULL),
(NULL, (SELECT id FROM genres WHERE slug = 'rnb'), 'Chipo Demo', 'Rejected Take', 'demo-rejected-take', 'Rejected sample song for testing moderation status.', 'assets/images/placeholder.svg', 'uploads/audio/kwetu-demo-tone.wav', 8, NULL, NULL, 0, 0, 'rejected', NULL),
(NULL, (SELECT id FROM genres WHERE slug = 'reggae'), 'Benson Demo', 'Archived Session', 'demo-archived-session', 'Archived sample song for testing archived content handling.', 'assets/images/placeholder.svg', 'uploads/audio/kwetu-demo-tone.wav', 8, DATE_SUB(CURDATE(), INTERVAL 90 DAY), NULL, 0, 0, 'archived', DATE_SUB(NOW(), INTERVAL 90 DAY));

INSERT INTO song_artists (song_id, artist_id, credit_role)
SELECT s.id, a.id, 'primary'
FROM songs s
JOIN artists a ON a.slug = CASE
    WHEN s.primary_artist_name = 'Amina Demo' THEN 'amina-demo'
    WHEN s.primary_artist_name = 'Benson Demo' THEN 'benson-demo'
    WHEN s.primary_artist_name = 'Chipo Demo' THEN 'chipo-demo'
    ELSE 'kafue-demo-collective'
END
WHERE s.slug LIKE 'demo-%';

INSERT INTO song_artists (song_id, artist_id, credit_role)
SELECT s.id, @amina_artist_id, 'featured'
FROM songs s
WHERE s.slug = 'demo-blue-hour';

INSERT INTO charts (title, chart_type, start_date, end_date, status) VALUES
('Demo Top 10', 'weekly', DATE_SUB(CURDATE(), INTERVAL 6 DAY), CURDATE(), 'published'),
('Demo Monthly Chart', 'monthly', DATE_SUB(CURDATE(), INTERVAL 30 DAY), CURDATE(), 'draft'),
('Demo Archived Chart', 'all_time', NULL, NULL, 'archived');
SET @demo_chart_id = LAST_INSERT_ID();

INSERT INTO chart_entries (chart_id, song_id, rank_position)
SELECT @demo_chart_id, s.id, ranked.rank_position
FROM (
    SELECT 'demo-morning-light' AS slug, 1 AS rank_position UNION ALL
    SELECT 'demo-home-ground', 2 UNION ALL
    SELECT 'demo-copper-sun', 3 UNION ALL
    SELECT 'demo-quiet-streets', 4 UNION ALL
    SELECT 'demo-blue-hour', 5 UNION ALL
    SELECT 'demo-grace-notes', 6 UNION ALL
    SELECT 'demo-river-walk', 7 UNION ALL
    SELECT 'demo-drum-circle', 8 UNION ALL
    SELECT 'demo-paper-moon', 9 UNION ALL
    SELECT 'demo-last-rehearsal', 10
) AS ranked
JOIN songs s ON s.slug = ranked.slug;

INSERT INTO playlists (user_id, title, description, artwork, visibility)
VALUES
(@amina_user_id, 'Demo Favourites', 'A public sample playlist for testing playlist relationships.', 'assets/images/placeholder.svg', 'public'),
(@benson_user_id, 'Private Practice Mix', 'A private sample playlist for testing visibility settings.', 'assets/images/placeholder.svg', 'private');
SET @public_playlist_id = LAST_INSERT_ID();
SET @private_playlist_id = @public_playlist_id + 1;

INSERT INTO playlist_songs (playlist_id, song_id, position)
SELECT @public_playlist_id, s.id, playlist_tracks.position
FROM (
    SELECT 'demo-morning-light' AS slug, 1 AS position UNION ALL
    SELECT 'demo-quiet-streets', 2 UNION ALL
    SELECT 'demo-home-ground', 3
) AS playlist_tracks
JOIN songs s ON s.slug = playlist_tracks.slug;

INSERT INTO playlist_songs (playlist_id, song_id, position)
SELECT @private_playlist_id, s.id, playlist_tracks.position
FROM (
    SELECT 'demo-blue-hour' AS slug, 1 AS position UNION ALL
    SELECT 'demo-river-walk', 2
) AS playlist_tracks
JOIN songs s ON s.slug = playlist_tracks.slug;

INSERT INTO song_plays (song_id, user_id, played_at)
SELECT s.id, NULL, DATE_SUB(NOW(), INTERVAL play_data.days_ago DAY)
FROM (
    SELECT 'demo-morning-light' AS slug, 0 AS days_ago UNION ALL
    SELECT 'demo-morning-light', 1 UNION ALL
    SELECT 'demo-morning-light', 2 UNION ALL
    SELECT 'demo-home-ground', 1 UNION ALL
    SELECT 'demo-home-ground', 3 UNION ALL
    SELECT 'demo-copper-sun', 2 UNION ALL
    SELECT 'demo-quiet-streets', 4
) AS play_data
JOIN songs s ON s.slug = play_data.slug;

INSERT INTO downloads (song_id, user_id, downloaded_at)
SELECT s.id, NULL, DATE_SUB(NOW(), INTERVAL download_data.days_ago DAY)
FROM (
    SELECT 'demo-morning-light' AS slug, 1 AS days_ago UNION ALL
    SELECT 'demo-home-ground', 2 UNION ALL
    SELECT 'demo-copper-sun', 3
) AS download_data
JOIN songs s ON s.slug = download_data.slug;

INSERT INTO contact_messages (name, email, subject, message, status, created_at) VALUES
('Taylor Sample', 'taylor.sample@example.com', 'Booking question', 'I would like to know what studio session types are available.', 'unread', DATE_SUB(NOW(), INTERVAL 1 DAY)),
('Jordan Sample', 'jordan.sample@example.com', 'Music submission', 'Please let me know how to submit a release for review.', 'read', DATE_SUB(NOW(), INTERVAL 3 DAY)),
('Morgan Sample', 'morgan.sample@example.com', 'Website feedback', 'The demo contact record is here to test the replied status.', 'replied', DATE_SUB(NOW(), INTERVAL 5 DAY)),
('Casey Sample', 'casey.sample@example.com', 'Old enquiry', 'The demo contact record is here to test archived messages.', 'archived', DATE_SUB(NOW(), INTERVAL 10 DAY));

INSERT INTO studio_bookings (artist_id, artist_name, email, phone, session_type, details, preferred_at, scheduled_at, song_title, song_file, duration_seconds, status, admin_notes, created_at) VALUES
(@amina_artist_id, 'Amina Demo', 'amina.demo@example.com', '+260 970 000 001', 'recording', 'Demo request for an evening vocal recording session with two guests.', DATE_ADD(NOW(), INTERVAL 5 DAY), NULL, NULL, NULL, NULL, 'requested', NULL, DATE_SUB(NOW(), INTERVAL 2 DAY)),
(@benson_artist_id, 'Benson Demo', 'benson.demo@example.com', '+260 970 000 002', 'beat_making', 'Demo request to produce a new instrumental and review arrangement ideas.', DATE_ADD(NOW(), INTERVAL 7 DAY), DATE_ADD(NOW(), INTERVAL 7 DAY), NULL, NULL, NULL, 'scheduled', 'Demo booking: time confirmed for testing the scheduled status.', DATE_SUB(NOW(), INTERVAL 4 DAY)),
(@collective_artist_id, 'Kafue Demo Collective', 'collective.demo@example.com', '+260 970 000 003', 'song_upload', 'Demo upload request with sample track metadata for testing the booking details.', DATE_SUB(NOW(), INTERVAL 2 DAY), DATE_SUB(NOW(), INTERVAL 1 DAY), 'Demo Upload Track', 'uploads/audio/kwetu-demo-tone.wav', 8, 'completed', 'Demo upload completed; sample audio only.', DATE_SUB(NOW(), INTERVAL 8 DAY)),
(@amina_artist_id, 'Amina Demo', 'amina.demo@example.com', '+260 970 000 001', 'video_shoot', 'Demo request for a short performance video shoot.', DATE_SUB(NOW(), INTERVAL 3 DAY), NULL, NULL, NULL, NULL, 'declined', 'Demo decline reason for testing the admin notes field.', DATE_SUB(NOW(), INTERVAL 6 DAY)),
(@benson_artist_id, 'Benson Demo', 'benson.demo@example.com', '+260 970 000 002', 'other', 'Demo request for a creative consultation and project planning session.', NULL, NULL, NULL, NULL, NULL, 'requested', NULL, DATE_SUB(NOW(), INTERVAL 1 DAY));

UPDATE site_settings SET setting_value = 'demo@kwetusounds.local' WHERE setting_key = 'site_email';
UPDATE site_settings SET setting_value = '+260 970 000 000' WHERE setting_key = 'site_phone';
UPDATE site_settings SET setting_value = 'https://example.com/kwetusounds-facebook' WHERE setting_key = 'facebook_url';
UPDATE site_settings SET setting_value = 'https://example.com/kwetusounds-instagram' WHERE setting_key = 'instagram_url';
UPDATE site_settings SET setting_value = 'https://example.com/kwetusounds-tiktok' WHERE setting_key = 'tiktok_url';
UPDATE site_settings SET setting_value = 'https://example.com/kwetusounds-youtube' WHERE setting_key = 'youtube_url';
