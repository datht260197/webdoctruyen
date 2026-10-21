/**
 * Advanced Text Reader Engine
 * Supports:
 * - Theme Switcher (Light / Dark / Sepia)
 * - Font Resizer & Typography Settings
 * - Auto-Scroll Mode (Adjustable Speeds)
 * - Smart AI / Web Speech Text-To-Speech (TTS)
 * - Hán-Việt & Glossary Dictionary Quick Lookup
 * - Anti-Leech User Watermarking
 */

class TextReaderEngine {
  constructor() {
    this.settings = {
      theme: 'dark', // 'light', 'sepia', 'dark'
      fontFamily: 'font-reader-serif',
      fontSize: 18, // in px
      lineHeight: 1.8,
      autoScrollSpeed: 2, // 1 to 5
    };

    this.storyId = null;
    this.chapterId = null;
    this.scrollTimeout = null;

    // Auto-scroll state
    this.isAutoScrolling = false;
    this.autoScrollAnimationFrame = null;

    // TTS state
    this.isTTSPlaying = false;
    this.ttsUtterance = null;
    this.ttsVoices = [];

    this.init();
  }

  init() {
    this.loadSettings();
    this.applySettings();
    this.bindScrollTracker();
    this.initTTS();
    this.initGlossarySelection();
    this.initAntiLeechWatermark();
  }

  loadSettings() {
    try {
      const saved = localStorage.getItem('webdoctruyen_reader_settings');
      if (saved) {
        this.settings = { ...this.settings, ...JSON.parse(saved) };
      }
    } catch (e) {}
  }

  saveSettings() {
    localStorage.setItem('webdoctruyen_reader_settings', JSON.stringify(this.settings));
  }

  setTheme(theme) {
    this.settings.theme = theme;
    this.applySettings();
    this.saveSettings();
  }

  setFontFamily(family) {
    this.settings.fontFamily = family;
    this.applySettings();
    this.saveSettings();
  }

  changeFontSize(delta) {
    const newSize = Math.max(14, Math.min(32, this.settings.fontSize + delta));
    this.settings.fontSize = newSize;
    this.applySettings();
    this.saveSettings();
  }

  setLineHeight(height) {
    this.settings.lineHeight = height;
    this.applySettings();
    this.saveSettings();
  }

  applySettings() {
    const readerContainer = document.getElementById('reader-container');
    const contentEl = document.getElementById('chapter-content');

    if (readerContainer) {
      readerContainer.setAttribute('data-reader-theme', this.settings.theme);
    }

    if (contentEl) {
      // Font family
      contentEl.classList.remove('font-reader-serif', 'font-reader-sans');
      contentEl.classList.add(this.settings.fontFamily);

      // Font size
      contentEl.style.fontSize = `${this.settings.fontSize}px`;

      // Line height
      contentEl.style.lineHeight = this.settings.lineHeight;
    }

    // Update active badges in settings UI
    document.querySelectorAll('[data-theme-btn]').forEach((btn) => {
      const theme = btn.getAttribute('data-theme-btn');
      if (theme === this.settings.theme) {
        btn.classList.add('ring-2', 'ring-cyan-500');
      } else {
        btn.classList.remove('ring-2', 'ring-cyan-500');
      }
    });

    const sizeEl = document.getElementById('reader-font-size-label');
    if (sizeEl) sizeEl.textContent = `${this.settings.fontSize}px`;
  }

  // ==========================================
  // MODULE 2: AUTO-SCROLL ENGINE
  // ==========================================
  toggleAutoScroll() {
    if (this.isAutoScrolling) {
      this.stopAutoScroll();
    } else {
      this.startAutoScroll();
    }
  }

  startAutoScroll() {
    if (this.isAutoScrolling) return;
    this.isAutoScrolling = true;

    const scrollStep = () => {
      if (!this.isAutoScrolling) return;

      const speed = this.settings.autoScrollSpeed || 2;
      window.scrollBy({ top: speed * 0.75, behavior: 'instant' });

      // Check if reached bottom of page
      if (window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 5) {
        this.stopAutoScroll();
        return;
      }

      this.autoScrollAnimationFrame = requestAnimationFrame(scrollStep);
    };

    this.autoScrollAnimationFrame = requestAnimationFrame(scrollStep);
    this.updateAutoScrollUI();
  }

  stopAutoScroll() {
    this.isAutoScrolling = false;
    if (this.autoScrollAnimationFrame) {
      cancelAnimationFrame(this.autoScrollAnimationFrame);
      this.autoScrollAnimationFrame = null;
    }
    this.updateAutoScrollUI();
  }

  setAutoScrollSpeed(speed) {
    this.settings.autoScrollSpeed = Math.max(1, Math.min(5, speed));
    this.saveSettings();
    this.updateAutoScrollUI();
  }

  updateAutoScrollUI() {
    const btn = document.getElementById('auto-scroll-btn');
    if (btn) {
      if (this.isAutoScrolling) {
        btn.classList.add('bg-cyan-500', 'text-black', 'font-bold');
        btn.classList.remove('bg-gray-800', 'text-gray-300');
        btn.innerHTML = `<i data-lucide="pause" class="w-4 h-4"></i> Dừng cuộn (${this.settings.autoScrollSpeed}x)`;
      } else {
        btn.classList.remove('bg-cyan-500', 'text-black', 'font-bold');
        btn.classList.add('bg-gray-800', 'text-gray-300');
        btn.innerHTML = `<i data-lucide="arrow-down" class="w-4 h-4"></i> Tự động cuộn`;
      }
      if (window.lucide && window.lucide.createIcons) {
        window.lucide.createIcons();
      }
    }
  }

  // ==========================================
  // MODULE 2 & 6: SMART TEXT-TO-SPEECH (TTS)
  // ==========================================
  initTTS() {
    if (!('speechSynthesis' in window)) return;

    const loadVoices = () => {
      this.ttsVoices = window.speechSynthesis.getVoices().filter((v) => v.lang.includes('vi') || v.lang.includes('vn'));
    };

    loadVoices();
    if (speechSynthesis.onvoiceschanged !== undefined) {
      speechSynthesis.onvoiceschanged = loadVoices;
    }
  }

  toggleTTS() {
    if (!('speechSynthesis' in window)) {
      alert('Trình duyệt của bạn chưa hỗ trợ giọng đọc Web Speech API.');
      return;
    }

    if (this.isTTSPlaying) {
      this.stopTTS();
    } else {
      this.startTTS();
    }
  }

  startTTS() {
    const content = document.getElementById('chapter-content');
    if (!content) return;

    window.speechSynthesis.cancel();

    // Extract plain text
    const cleanText = content.innerText || content.textContent;
    this.ttsUtterance = new SpeechSynthesisUtterance(cleanText);

    // Prefer Vietnamese voice if available
    const viVoice = this.ttsVoices.find((v) => v.lang.includes('vi') || v.lang.includes('VN'));
    if (viVoice) {
      this.ttsUtterance.voice = viVoice;
    }
    this.ttsUtterance.rate = 1.0;
    this.ttsUtterance.pitch = 1.0;

    this.ttsUtterance.onstart = () => {
      this.isTTSPlaying = true;
      this.updateTTSUI();
    };

    this.ttsUtterance.onend = () => {
      this.isTTSPlaying = false;
      this.updateTTSUI();
    };

    this.ttsUtterance.onerror = () => {
      this.isTTSPlaying = false;
      this.updateTTSUI();
    };

    window.speechSynthesis.speak(this.ttsUtterance);
  }

  stopTTS() {
    if ('speechSynthesis' in window) {
      window.speechSynthesis.cancel();
    }
    this.isTTSPlaying = false;
    this.updateTTSUI();
  }

  updateTTSUI() {
    const btn = document.getElementById('tts-toggle-btn');
    if (btn) {
      if (this.isTTSPlaying) {
        btn.classList.add('bg-pink-500', 'text-white');
        btn.classList.remove('bg-gray-800', 'text-gray-300');
        btn.innerHTML = `<i data-lucide="volume-x" class="w-4 h-4"></i> Dừng đọc AI`;
      } else {
        btn.classList.remove('bg-pink-500', 'text-white');
        btn.classList.add('bg-gray-800', 'text-gray-300');
        btn.innerHTML = `<i data-lucide="volume-2" class="w-4 h-4"></i> Đọc giọng AI`;
      }
      if (window.lucide && window.lucide.createIcons) {
        window.lucide.createIcons();
      }
    }
  }

  // ==========================================
  // MODULE 6: HÁN-VIỆT & GLOSSARY LOOKUP
  // ==========================================
  initGlossarySelection() {
    document.addEventListener('mouseup', () => this.handleTextSelection());
    document.addEventListener('touchend', () => this.handleTextSelection());
  }

  handleTextSelection() {
    const selection = window.getSelection();
    if (!selection || selection.isCollapsed) {
      this.hideGlossaryPopup();
      return;
    }

    const selectedText = selection.toString().trim();
    if (selectedText.length >= 2 && selectedText.length <= 30 && selectedText.split(' ').length <= 4) {
      const range = selection.getRangeAt(0);
      const rect = range.getBoundingClientRect();
      this.showGlossaryPopup(selectedText, rect);
    }
  }

  showGlossaryPopup(term, rect) {
    let popup = document.getElementById('glossary-popup');
    if (!popup) {
      popup = document.createElement('div');
      popup.id = 'glossary-popup';
      popup.className = 'fixed z-50 p-3 rounded-2xl bg-gray-900/95 border border-cyan-500/40 text-xs shadow-2xl backdrop-blur-md max-w-xs transition-all';
      document.body.appendChild(popup);
    }

    popup.style.top = `${Math.max(10, rect.top + window.scrollY - 80)}px`;
    popup.style.left = `${Math.min(window.innerWidth - 250, Math.max(10, rect.left + rect.width / 2 - 120))}px`;
    popup.classList.remove('hidden');

    popup.innerHTML = `
      <div class="space-y-1">
        <div class="font-bold text-cyan-400 flex items-center justify-between">
          <span>🔍 Tra từ: "${term}"</span>
          <button onclick="document.getElementById('glossary-popup').classList.add('hidden')" class="text-gray-400 hover:text-white">&times;</button>
        </div>
        <p class="text-[11px] text-gray-300" id="glossary-meaning">Đang tra cứu từ điển...</p>
      </div>
    `;

    // Fetch from glossary API
    fetch(`/api/glossary/lookup?term=${encodeURIComponent(term)}`)
      .then((res) => res.json())
      .then((data) => {
        const meaningEl = document.getElementById('glossary-meaning');
        if (meaningEl) {
          if (data && data.meaning) {
            meaningEl.innerHTML = `<span class="text-amber-300 font-semibold">${data.han_viet || ''}</span>: ${data.meaning}`;
          } else {
            meaningEl.textContent = `Thuật ngữ / danh từ trong truyện: ${term}`;
          }
        }
      })
      .catch(() => {
        const meaningEl = document.getElementById('glossary-meaning');
        if (meaningEl) meaningEl.textContent = `Thuật ngữ: ${term}`;
      });
  }

  hideGlossaryPopup() {
    const popup = document.getElementById('glossary-popup');
    if (popup) popup.classList.add('hidden');
  }

  // ==========================================
  // MODULE 8: ANTI-LEECH & USER WATERMARKING
  // ==========================================
  initAntiLeechWatermark() {
    const readerContainer = document.getElementById('reader-container');
    if (!readerContainer) return;

    // Check if watermark already exists
    if (document.getElementById('anti-leech-watermark')) return;

    const canvas = document.createElement('canvas');
    canvas.width = 300;
    canvas.height = 150;
    const ctx = canvas.getContext('2d');
    if (!ctx) return;

    ctx.rotate((-20 * Math.PI) / 180);
    ctx.font = '12px Plus Jakarta Sans, sans-serif';
    ctx.fillStyle = 'rgba(150, 150, 150, 0.05)'; // Very subtle watermark
    const metaEl = document.getElementById('reader-metadata');
    const userLabel = metaEl?.getAttribute('data-user-label') || 'BunAudio';
    ctx.fillText(userLabel, 20, 100);

    const watermarkPattern = canvas.toDataURL();
    const watermarkDiv = document.createElement('div');
    watermarkDiv.id = 'anti-leech-watermark';
    watermarkDiv.style.cssText = `
      position: absolute;
      top: 0; left: 0; right: 0; bottom: 0;
      pointer-events: none;
      background-image: url(${watermarkPattern});
      background-repeat: repeat;
      z-index: 5;
    `;

    readerContainer.style.position = 'relative';
    readerContainer.appendChild(watermarkDiv);
  }

  bindScrollTracker() {
    window.addEventListener('scroll', () => {
      clearTimeout(this.scrollTimeout);
      this.scrollTimeout = setTimeout(() => {
        this.trackScrollProgress();
      }, 500);
    });
  }

  trackScrollProgress() {
    const content = document.getElementById('chapter-content');
    if (!content) return;

    const totalHeight = document.documentElement.scrollHeight - window.innerHeight;
    const progress = totalHeight > 0 ? (window.scrollY / totalHeight) * 100 : 0;

    const progressEl = document.getElementById('reading-progress-bar');
    if (progressEl) {
      progressEl.style.width = `${Math.min(100, Math.max(0, progress))}%`;
    }

    // Sync to backend if attributes present
    const metaEl = document.getElementById('reader-metadata');
    if (metaEl) {
      const storyId = metaEl.getAttribute('data-story-id');
      const chapterId = metaEl.getAttribute('data-chapter-id');

      if (storyId && chapterId) {
        fetch('/api/progress/sync', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
          },
          body: JSON.stringify({
            story_id: storyId,
            chapter_id: chapterId,
            format: 'text',
            scroll_percentage: Math.round(progress),
          }),
        }).catch(() => {});
      }
    }
  }

  toggleFullscreen() {
    if (!document.fullscreenElement) {
      document.documentElement.requestFullscreen().catch(() => {});
    } else {
      if (document.exitFullscreen) {
        document.exitFullscreen();
      }
    }
  }
}

// Global initialization
window.textReader = new TextReaderEngine();
