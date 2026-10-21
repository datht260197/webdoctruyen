/**
 * Global Persistent Audio Player Engine
 * Supports background playback, lock-screen MediaSession controls,
 * playlist queues, speed changes, and auto-syncing progress.
 */

class AudioPlayerEngine {
  constructor() {
    this.audio = null;
    this.currentTrack = null;
    this.queue = [];
    this.currentIndex = -1;
    this.isPlaying = false;
    this.duration = 0;
    this.currentTime = 0;
    this.playbackRate = 1.0;
    this.sleepTimerId = null;
    this.sleepTimerRemaining = 0;
    this.sleepTimerMode = null; // 'timer' or 'end_of_chapter'
    this.syncIntervalId = null;
    this.isFullPlayerOpen = false;

    this.init();
  }

  init() {
    // Find or create global audio element
    let existingAudio = document.getElementById('global-audio-element');
    if (!existingAudio) {
      this.audio = document.createElement('audio');
      this.audio.id = 'global-audio-element';
      this.audio.preload = 'metadata';
      document.body.appendChild(this.audio);
    } else {
      this.audio = existingAudio;
    }

    // Preserve pitch on speed change (Pitch correction)
    if ('preservesPitch' in this.audio) {
      this.audio.preservesPitch = true;
    } else if ('webkitPreservesPitch' in this.audio) {
      this.audio.webkitPreservesPitch = true;
    }

    this.bindAudioEvents();
    this.initMediaSession();
    this.restoreFromLocalStorage();

    // Setup periodic sync
    this.syncIntervalId = setInterval(() => {
      if (this.isPlaying && this.currentTrack) {
        this.syncProgress();
      }
    }, 15000);
  }

  bindAudioEvents() {
    this.audio.addEventListener('play', () => {
      this.isPlaying = true;
      this.updateUI();
      this.updateMediaSessionState();
    });

    this.audio.addEventListener('pause', () => {
      this.isPlaying = false;
      this.updateUI();
      this.updateMediaSessionState();
      this.syncProgress();
    });

    this.audio.addEventListener('timeupdate', () => {
      this.currentTime = this.audio.currentTime;
      this.updateProgressBar();
      this.updateMediaSessionPosition();
    });

    this.audio.addEventListener('loadedmetadata', () => {
      this.duration = this.audio.duration || (this.currentTrack ? this.currentTrack.duration : 0);
      this.updateUI();
    });

    this.audio.addEventListener('ended', () => {
      this.onTrackEnded();
    });

    this.audio.addEventListener('error', (e) => {
      console.warn('Audio playback error:', e);
      this.isPlaying = false;
      this.updateUI();
    });
  }

  initMediaSession() {
    if (!('mediaSession' in navigator)) return;

    navigator.mediaSession.setActionHandler('play', () => this.play());
    navigator.mediaSession.setActionHandler('pause', () => this.pause());
    navigator.mediaSession.setActionHandler('seekbackward', (details) => {
      const skipTime = details.seekOffset || 15;
      this.seek(Math.max(this.audio.currentTime - skipTime, 0));
    });
    navigator.mediaSession.setActionHandler('seekforward', (details) => {
      const skipTime = details.seekOffset || 15;
      this.seek(Math.min(this.audio.currentTime + skipTime, this.duration || 0));
    });
    navigator.mediaSession.setActionHandler('previoustrack', () => this.previousTrack());
    navigator.mediaSession.setActionHandler('nexttrack', () => this.nextTrack());

    try {
      navigator.mediaSession.setActionHandler('seekto', (details) => {
        if (details.seekTime !== null && details.seekTime !== undefined) {
          this.seek(details.seekTime);
        }
      });
    } catch (e) {
      // seekto not supported in some older browsers
    }
  }

  updateMediaSessionMetadata() {
    if (!('mediaSession' in navigator) || !this.currentTrack) return;

    navigator.mediaSession.metadata = new MediaMetadata({
      title: this.currentTrack.title || 'Chương Audio',
      artist: this.currentTrack.narrator || this.currentTrack.author || 'Web Đọc Truyện',
      album: this.currentTrack.story_title || 'Web Đọc Truyện',
      artwork: [
        {
          src: this.currentTrack.cover_image || '/default-cover.jpg',
          sizes: '512x512',
          type: 'image/jpeg',
        },
      ],
    });
  }

  updateMediaSessionState() {
    if (!('mediaSession' in navigator)) return;
    navigator.mediaSession.playbackState = this.isPlaying ? 'playing' : 'paused';
  }

  updateMediaSessionPosition() {
    if (!('mediaSession' in navigator) || !('setPositionState' in navigator.mediaSession)) return;
    if (this.duration && !isNaN(this.duration) && isFinite(this.duration)) {
      try {
        navigator.mediaSession.setPositionState({
          duration: Math.max(0, this.duration),
          playbackRate: this.playbackRate,
          position: Math.min(Math.max(0, this.currentTime), this.duration),
        });
      } catch (err) {
        // Silently catch occasional sync jitter
      }
    }
  }

  /**
   * Load and play a specific track
   */
  async loadTrack(track, autoPlay = true, resumeSeconds = 0) {
    this.currentTrack = track;
    this.audio.src = track.audio_url;
    this.audio.playbackRate = this.playbackRate;

    this.updateMediaSessionMetadata();
    this.saveToLocalStorage();

    if (resumeSeconds > 0) {
      this.audio.currentTime = resumeSeconds;
    }

    if (autoPlay) {
      try {
        await this.audio.play();
        this.isPlaying = true;
      } catch (err) {
        console.log('Autoplay prevented by browser policy:', err);
        this.isPlaying = false;
      }
    }

    this.updateUI();
  }

  play() {
    if (!this.audio.src && this.currentTrack) {
      this.loadTrack(this.currentTrack, true);
    } else {
      this.audio.play();
    }
  }

  pause() {
    this.audio.pause();
  }

  togglePlay() {
    if (this.isPlaying) {
      this.pause();
    } else {
      this.play();
    }
  }

  seek(seconds) {
    if (this.audio) {
      this.audio.currentTime = Math.max(0, Math.min(seconds, this.duration || 999999));
    }
  }

  setSpeed(rate) {
    this.playbackRate = parseFloat(rate);
    if (this.audio) {
      this.audio.playbackRate = this.playbackRate;
    }
    this.updateUI();
    this.updateMediaSessionPosition();
  }

  nextTrack() {
    if (this.queue.length > 0 && this.currentIndex < this.queue.length - 1) {
      this.currentIndex++;
      this.loadTrack(this.queue[this.currentIndex], true);
    } else if (this.currentTrack && this.currentTrack.next_chapter_id) {
      // Auto fetch next chapter info
      fetch(`/api/audio/info/${this.currentTrack.next_chapter_id}`)
        .then((res) => res.json())
        .then((data) => this.loadTrack(data, true))
        .catch(console.error);
    }
  }

  previousTrack() {
    if (this.audio.currentTime > 5) {
      this.seek(0);
    } else if (this.queue.length > 0 && this.currentIndex > 0) {
      this.currentIndex--;
      this.loadTrack(this.queue[this.currentIndex], true);
    }
  }

  onTrackEnded() {
    this.syncProgress(true);
    if (this.sleepTimerMode === 'end_of_chapter') {
      this.sleepTimerMode = null;
      this.pause();
      this.updateUI();
      return;
    }
    this.nextTrack();
  }

  setSleepTimer(minutes) {
    if (this.sleepTimerId) {
      clearInterval(this.sleepTimerId);
      this.sleepTimerId = null;
    }

    if (minutes === 'end_of_chapter') {
      this.sleepTimerMode = 'end_of_chapter';
      this.sleepTimerRemaining = 0;
      this.updateUI();
      return;
    }

    this.sleepTimerMode = 'timer';

    if (minutes <= 0) {
      this.sleepTimerRemaining = 0;
      this.sleepTimerMode = null;
      this.updateUI();
      return;
    }

    this.sleepTimerRemaining = minutes * 60;
    this.updateUI();

    this.sleepTimerId = setInterval(() => {
      this.sleepTimerRemaining--;
      this.updateUI();

      if (this.sleepTimerRemaining <= 0) {
        clearInterval(this.sleepTimerId);
        this.sleepTimerId = null;
        this.sleepTimerMode = null;
        this.pause();
      }
    }, 1000);
  }

  async postTimestampComment(text) {
    if (!this.currentTrack || !text.trim()) return;

    try {
      const res = await fetch('/api/audio/comments', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
        },
        body: JSON.stringify({
          chapter_id: this.currentTrack.id,
          timestamp_seconds: Math.floor(this.currentTime),
          comment_text: text.trim(),
        }),
      });
      return await res.json();
    } catch (e) {
      console.error('Error posting timestamp comment:', e);
    }
  }

  syncProgress(isCompleted = false) {
    if (!this.currentTrack) return;

    fetch('/api/progress/sync', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
      },
      body: JSON.stringify({
        story_id: this.currentTrack.story_id,
        chapter_id: this.currentTrack.id,
        format: 'audio',
        progress_seconds: Math.floor(this.currentTime),
      }),
    }).catch(() => {});
  }

  saveToLocalStorage() {
    if (this.currentTrack) {
      localStorage.setItem('webdoctruyen_audio_track', JSON.stringify({
        track: this.currentTrack,
        currentTime: this.currentTime,
      }));
    }
  }

  restoreFromLocalStorage() {
    try {
      const saved = localStorage.getItem('webdoctruyen_audio_track');
      if (saved) {
        const parsed = JSON.parse(saved);
        if (parsed.track) {
          this.currentTrack = parsed.track;
          this.currentTime = parsed.currentTime || 0;
          this.audio.src = parsed.track.audio_url;
          this.audio.currentTime = this.currentTime;
          this.updateUI();
        }
      }
    } catch (e) {}
  }

  formatTime(seconds) {
    if (!seconds || isNaN(seconds)) return '00:00';
    const mins = Math.floor(seconds / 60);
    const secs = Math.floor(seconds % 60);
    return `${mins.toString().padStart(2, '0')}:${secs.toString().padStart(2, '0')}`;
  }

  updateProgressBar() {
    const miniProgress = document.getElementById('audio-mini-progress');
    const fullProgress = document.getElementById('audio-full-progress');
    const currentTimeEl = document.getElementById('audio-current-time');
    const fullCurrentTimeEl = document.getElementById('audio-full-current-time');

    const percent = this.duration > 0 ? (this.currentTime / this.duration) * 100 : 0;

    if (miniProgress) miniProgress.value = percent;
    if (fullProgress) fullProgress.value = percent;
    if (currentTimeEl) currentTimeEl.textContent = this.formatTime(this.currentTime);
    if (fullCurrentTimeEl) fullCurrentTimeEl.textContent = this.formatTime(this.currentTime);
  }

  updateUI() {
    const playerBar = document.getElementById('global-audio-bar');
    if (!playerBar) return;

    if (!this.currentTrack) {
      playerBar.classList.add('hidden');
      return;
    }

    playerBar.classList.remove('hidden');

    // Update track titles and details
    document.querySelectorAll('[data-player="title"]').forEach((el) => {
      el.textContent = this.currentTrack.title;
    });
    document.querySelectorAll('[data-player="story"]').forEach((el) => {
      el.textContent = this.currentTrack.story_title;
    });
    document.querySelectorAll('[data-player="narrator"]').forEach((el) => {
      el.textContent = this.currentTrack.narrator ? `MC: ${this.currentTrack.narrator}` : (this.currentTrack.author || '');
    });
    document.querySelectorAll('[data-player="cover"]').forEach((el) => {
      el.src = this.currentTrack.cover_image || '/default-cover.jpg';
    });

    // Update Play/Pause icons
    document.querySelectorAll('[data-player="play-icon"]').forEach((icon) => {
      if (this.isPlaying) {
        icon.classList.add('hidden');
      } else {
        icon.classList.remove('hidden');
      }
    });
    document.querySelectorAll('[data-player="pause-icon"]').forEach((icon) => {
      if (this.isPlaying) {
        icon.classList.remove('hidden');
      } else {
        icon.classList.add('hidden');
      }
    });

    // Update duration
    const durationEl = document.getElementById('audio-duration');
    const fullDurationEl = document.getElementById('audio-full-duration');
    if (durationEl) durationEl.textContent = this.formatTime(this.duration);
    if (fullDurationEl) fullDurationEl.textContent = this.formatTime(this.duration);

    // Update speed indicators
    document.querySelectorAll('[data-player="speed-text"]').forEach((el) => {
      el.textContent = `${this.playbackRate}x`;
    });

    // Update sleep timer badge
    const sleepEl = document.getElementById('audio-sleep-badge');
    if (sleepEl) {
      if (this.sleepTimerRemaining > 0) {
        sleepEl.classList.remove('hidden');
        sleepEl.textContent = `${Math.ceil(this.sleepTimerRemaining / 60)}m`;
      } else {
        sleepEl.classList.add('hidden');
      }
    }
  }
}

// Global instance
window.audioEngine = new AudioPlayerEngine();

// Export helper for window
window.playAudioChapter = function(chapterId) {
  fetch(`/api/audio/info/${chapterId}`)
    .then(res => res.json())
    .then(track => {
      window.audioEngine.loadTrack(track, true);
    })
    .catch(err => {
      console.error('Error fetching chapter audio info:', err);
    });
};
