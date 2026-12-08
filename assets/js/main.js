document.addEventListener('DOMContentLoaded', () => {
  const songAudioInput = document.getElementById('song-audio-file');
  const songDurationInput = document.getElementById('song-duration-seconds');
  const durationHint = document.getElementById('song-duration-hint');
  if (songAudioInput && songDurationInput && durationHint) {
    let activeObjectUrl = null;
    songAudioInput.addEventListener('change', () => {
      if (activeObjectUrl) URL.revokeObjectURL(activeObjectUrl);
      const file = songAudioInput.files && songAudioInput.files[0];
      if (!file) return;

      songDurationInput.value = '';
      durationHint.textContent = 'Detecting track length...';
      const objectUrl = URL.createObjectURL(file);
      activeObjectUrl = objectUrl;
      const preview = new Audio();
      preview.preload = 'metadata';
      preview.addEventListener('loadedmetadata', () => {
        if (activeObjectUrl !== objectUrl) {
          URL.revokeObjectURL(objectUrl);
          return;
        }
        if (Number.isFinite(preview.duration) && preview.duration > 0) {
          const seconds = Math.round(preview.duration);
          songDurationInput.value = String(seconds);
          durationHint.textContent = 'Detected track length: ' + Math.floor(seconds / 60) + ':' + String(seconds % 60).padStart(2, '0');
        } else {
          durationHint.textContent = 'Track length could not be detected for this file.';
        }
        URL.revokeObjectURL(objectUrl);
        activeObjectUrl = null;
      }, { once: true });
      preview.addEventListener('error', () => {
        if (activeObjectUrl !== objectUrl) {
          URL.revokeObjectURL(objectUrl);
          return;
        }
        durationHint.textContent = 'Track length could not be detected for this file.';
        URL.revokeObjectURL(objectUrl);
        activeObjectUrl = null;
      }, { once: true });
      preview.src = objectUrl;
    });
  }

  const releaseType = document.getElementById('release-type');
  const albumTitleField = document.querySelector('.album-title-field');
  const albumTitleInput = document.getElementById('album-title');
  const bulkTrackField = document.querySelector('.bulk-track-field');
  const bulkAudioInput = document.getElementById('bulk-audio-files');
  const bulkDurationFields = document.getElementById('bulk-duration-fields');
  const bulkUploadStatus = document.getElementById('bulk-upload-status');
  const titleField = document.querySelector('.single-title-field');
  const titleInput = document.getElementById('song-title');
  const singleAudioField = document.querySelector('.single-audio-field');
  const songForm = document.getElementById('admin-song-form');
  let bulkMetadataPromise = Promise.resolve();
  let bulkSelectionVersion = 0;

  if (bulkAudioInput && bulkDurationFields && bulkUploadStatus) {
    bulkAudioInput.addEventListener('change', () => {
      const version = ++bulkSelectionVersion;
      const files = Array.from(bulkAudioInput.files || []);
      bulkDurationFields.replaceChildren();
      bulkAudioInput.setCustomValidity(files.length > 10 ? 'Select no more than 10 tracks.' : '');
      if (files.length > 0) {
        const singleAudio = document.getElementById('song-audio-file');
        if (singleAudio) singleAudio.value = '';
      }
      updateUploadMode();

      if (!files.length) {
        bulkUploadStatus.textContent = 'Choose EP or Album to enable batch uploads.';
        bulkMetadataPromise = Promise.resolve();
        return;
      }
      if (files.length > 10) {
        bulkUploadStatus.textContent = 'Select no more than 10 audio files per batch.';
        bulkMetadataPromise = Promise.resolve();
        return;
      }

      bulkUploadStatus.textContent = 'Reading track lengths...';
      bulkMetadataPromise = Promise.all(files.map((file) => new Promise((resolve) => {
        const objectUrl = URL.createObjectURL(file);
        const preview = new Audio();
        preview.preload = 'metadata';
        const finish = (seconds) => {
          URL.revokeObjectURL(objectUrl);
          resolve(Number.isFinite(seconds) && seconds > 0 ? Math.round(seconds) : '');
        };
        preview.addEventListener('loadedmetadata', () => finish(preview.duration), { once: true });
        preview.addEventListener('error', () => finish(''), { once: true });
        preview.src = objectUrl;
      }))).then((durations) => {
        if (version !== bulkSelectionVersion) return;
        durations.forEach((seconds, index) => {
          const field = document.createElement('input');
          field.type = 'hidden';
          field.name = 'bulk_durations[' + index + ']';
          field.value = seconds;
          bulkDurationFields.appendChild(field);
        });
        const detected = durations.filter((seconds) => seconds !== '').length;
        bulkUploadStatus.textContent = detected === files.length
          ? files.length + ' tracks ready; track lengths detected automatically.'
          : files.length + ' tracks ready; some track lengths could not be detected.';
      });
    });

    const singleAudio = document.getElementById('song-audio-file');
    if (singleAudio) {
      singleAudio.addEventListener('change', () => {
        if (singleAudio.files && singleAudio.files.length) {
          bulkAudioInput.value = '';
          bulkDurationFields.replaceChildren();
          bulkSelectionVersion++;
          bulkMetadataPromise = Promise.resolve();
          bulkAudioInput.setCustomValidity('');
          bulkUploadStatus.textContent = 'Choose EP or Album to enable batch uploads.';
          updateUploadMode();
        }
      });
    }

    if (songForm) {
      songForm.addEventListener('submit', (event) => {
        if (!bulkAudioInput.files || !bulkAudioInput.files.length) return;
        event.preventDefault();
        const submitButton = songForm.querySelector('button[type="submit"]');
        if (submitButton) submitButton.disabled = true;
        bulkUploadStatus.textContent = 'Preparing tracks...';
        bulkMetadataPromise.then(() => songForm.submit());
      });
    }
  }

  const updateUploadMode = () => {
    if (!releaseType || !bulkTrackField || !bulkAudioInput) return;
    const isAlbumRelease = releaseType.value === 'ep' || releaseType.value === 'album';
    const canBulkUpload = isAlbumRelease && (!songForm || songForm.dataset.action !== 'update');
    const isBulkUpload = canBulkUpload && bulkAudioInput.files && bulkAudioInput.files.length > 0;
    bulkTrackField.hidden = !canBulkUpload;
    bulkAudioInput.disabled = !canBulkUpload;
    if (albumTitleField && albumTitleInput) {
      albumTitleField.hidden = !isAlbumRelease;
      albumTitleInput.disabled = !isAlbumRelease;
      albumTitleInput.required = isAlbumRelease;
    }
    if (titleField && titleInput) {
      titleField.hidden = Boolean(isBulkUpload);
      titleInput.disabled = Boolean(isBulkUpload);
      titleInput.required = !isBulkUpload;
    }
    if (singleAudioField) {
      singleAudioField.hidden = Boolean(isBulkUpload);
      const singleAudio = document.getElementById('song-audio-file');
      if (singleAudio) singleAudio.disabled = Boolean(isBulkUpload);
    }
  };

  if (releaseType && albumTitleField && albumTitleInput) {
    releaseType.addEventListener('change', () => {
      if (releaseType.value === 'single' && bulkAudioInput) {
        bulkAudioInput.value = '';
        bulkDurationFields.replaceChildren();
        bulkSelectionVersion++;
        bulkMetadataPromise = Promise.resolve();
        bulkUploadStatus.textContent = 'Choose EP or Album to enable batch uploads.';
      }
      updateUploadMode();
    });
    updateUploadMode();
  }

  const sessionType = document.getElementById('session-type');
  if (sessionType) {
    const songFields = document.querySelector('.song-upload-fields');
    const artistNameGroup = document.getElementById('artist-name').closest('.form-group');
    const songArtistGroup = document.querySelector('.song-upload-artist');
    const songArtist = document.getElementById('song-artist');
    const songTitle = document.getElementById('song-title');
    const songDuration = document.getElementById('duration-seconds');
    const songFile = document.getElementById('song-file');
    const updateSongFields = () => {
      const needsSong = sessionType.value === 'song_upload';
      songFields.hidden = !needsSong;
      songArtistGroup.hidden = !needsSong;
      artistNameGroup.hidden = needsSong;
      document.getElementById('artist-name').disabled = needsSong;
      songArtist.disabled = !needsSong;
      songArtist.required = needsSong;
      songTitle.disabled = !needsSong;
      songTitle.required = needsSong;
      songDuration.disabled = !needsSong;
      songDuration.required = needsSong;
      songFile.disabled = !needsSong;
      songFile.required = needsSong;
    };
    sessionType.addEventListener('change', updateSongFields);
    updateSongFields();
  }

  const menu = document.querySelector('.menu-toggle');
  const nav = document.querySelector('.main-nav');
  if (menu && nav) {
    menu.addEventListener('click', () => {
      const open = nav.classList.toggle('open');
      menu.setAttribute('aria-expanded', String(open));
    });
  }

  const player = document.getElementById('audio-player');
  const audio = document.getElementById('audio-element');
  if (!player || !audio) return;
  const baseUrl = document.body.dataset.baseUrl || '';

  let queue = [];
  let currentIndex = -1;
  const toggle = document.getElementById('player-toggle');
  const title = document.getElementById('player-title');
  const artist = document.getElementById('player-artist');
  const artwork = document.getElementById('player-artwork');
  const progress = document.getElementById('player-progress');
  const volume = document.getElementById('player-volume');
  const current = document.getElementById('player-current');
  const duration = document.getElementById('player-duration');
  const error = document.getElementById('player-error');

  const formatTime = (seconds) => {
    if (!Number.isFinite(seconds)) return '0:00';
    return Math.floor(seconds / 60) + ':' + String(Math.floor(seconds % 60)).padStart(2, '0');
  };

  const collectQueue = () => {
    queue = Array.from(document.querySelectorAll('[data-song-url]')).map((button) => ({
      url: button.dataset.songUrl,
      title: button.dataset.songTitle,
      artist: button.dataset.songArtist,
      artwork: button.dataset.songArtwork || baseUrl + '/assets/images/placeholder.svg',
      id: button.dataset.songId
    }));
  };

  const load = (index, autoplay = true) => {
    if (index < 0 || index >= queue.length) return;
    currentIndex = index;
    const song = queue[index];
    audio.src = song.url;
    title.textContent = song.title;
    artist.textContent = song.artist;
    artwork.src = song.artwork;
    artwork.alt = song.title + ' artwork';
    player.hidden = false;
    error.textContent = '';
    if (autoplay) audio.play().catch(() => { error.textContent = 'This song could not be played.'; });
    if (song.id) {
      fetch(baseUrl + '/play.php?id=' + encodeURIComponent(song.id), { method: 'POST', headers: { 'X-Requested-With': 'XMLHttpRequest' } });
    }
  };

  collectQueue();
  document.querySelectorAll('[data-song-url]').forEach((button, index) => {
    button.addEventListener('click', () => load(index));
  });

  toggle.addEventListener('click', () => {
    if (!audio.src) return;
    if (audio.paused) audio.play().catch(() => { error.textContent = 'This song could not be played.'; });
    else audio.pause();
  });
  document.getElementById('player-prev').addEventListener('click', () => load(currentIndex > 0 ? currentIndex - 1 : queue.length - 1));
  document.getElementById('player-next').addEventListener('click', () => load(currentIndex >= 0 ? (currentIndex + 1) % queue.length : 0));
  audio.addEventListener('play', () => { toggle.textContent = 'Pause'; toggle.setAttribute('aria-label', 'Pause'); });
  audio.addEventListener('pause', () => { toggle.textContent = 'Play'; toggle.setAttribute('aria-label', 'Play'); });
  audio.addEventListener('loadedmetadata', () => { duration.textContent = formatTime(audio.duration); });
  audio.addEventListener('timeupdate', () => {
    current.textContent = formatTime(audio.currentTime);
    progress.value = audio.duration ? String((audio.currentTime / audio.duration) * 100) : '0';
  });
  audio.addEventListener('ended', () => load((currentIndex + 1) % queue.length));
  audio.addEventListener('error', () => { error.textContent = 'This song could not be played.'; });
  progress.addEventListener('input', () => {
    if (audio.duration) audio.currentTime = (Number(progress.value) / 100) * audio.duration;
  });
  volume.addEventListener('input', () => { audio.volume = Number(volume.value); });
});