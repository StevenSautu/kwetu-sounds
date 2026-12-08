</main>
<footer class="site-footer">
    <div class="container footer-grid">
        <div>
            <a class="brand footer-brand" href="<?= e(site_url('index.php')) ?>"><span class="brand-mark">KS</span><span><?= e(setting('site_name', 'Kwetu Sounds')) ?></span></a>
            <p><?= e(setting('site_description')) ?></p>
        </div>
        <div>
            <h3>Explore</h3>
            <a href="<?= e(site_url('index.php')) ?>">Home</a>
            <a href="<?= e(site_url('artists.php')) ?>">Artists</a>
            <a href="<?= e(site_url('music.php')) ?>">Music</a>
            <a href="<?= e(site_url('top-10.php')) ?>">Top 10</a>
            <a href="<?= e(site_url('studio.php')) ?>">Book a studio session</a>
        </div>
        <div>
            <h3>Contact</h3>
            <?php if (setting('site_email')): ?><a href="mailto:<?= e(setting('site_email')) ?>"><?= e(setting('site_email')) ?></a><?php endif; ?>
            <?php if (setting('site_phone')): ?><a href="tel:<?= e(setting('site_phone')) ?>"><?= e(setting('site_phone')) ?></a><?php endif; ?>
            <a href="<?= e(site_url('contact.php')) ?>">Send a message</a>
        </div>
        <div>
            <h3>Follow</h3>
            <?php foreach (['facebook_url' => 'Facebook', 'instagram_url' => 'Instagram', 'tiktok_url' => 'TikTok', 'youtube_url' => 'YouTube'] as $key => $label): ?>
                <?php if (setting($key)): ?><a href="<?= e(setting($key)) ?>" target="_blank" rel="noopener"><?= $label ?></a><?php endif; ?>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="container footer-bottom">&copy; <?= date('Y') ?> <?= e(setting('site_name', 'Kwetu Sounds')) ?>. All rights reserved.</div>
</footer>
<div class="audio-player" id="audio-player" aria-live="polite" hidden>
    <button type="button" id="player-prev" aria-label="Previous song">&laquo;</button>
    <button type="button" id="player-toggle" aria-label="Play">Play</button>
    <button type="button" id="player-next" aria-label="Next song">&raquo;</button>
    <img id="player-artwork" src="<?= e(site_url('assets/images/placeholder.svg')) ?>" alt="">
    <div class="player-meta"><strong id="player-title">Song title</strong><span id="player-artist">Artist</span></div>
    <span id="player-current">0:00</span>
    <input id="player-progress" type="range" min="0" max="100" value="0" aria-label="Seek">
    <span id="player-duration">0:00</span>
    <input id="player-volume" type="range" min="0" max="1" step="0.05" value="1" aria-label="Volume">
    <span id="player-error" class="player-error"></span>
</div>
<audio id="audio-element" preload="none"></audio>
<script src="<?= e(site_url('assets/js/main.js?v=20261204-3')) ?>"></script>
</body>
</html>