import * as Turbo from '@hotwired/turbo';
import Alpine from 'alpinejs';
import { createIcons, icons } from 'lucide';
import './audio-player';
import './text-reader';

// Start Alpine
window.Alpine = Alpine;
Alpine.start();

// Initialize Lucide icons on DOMContentLoaded and Turbo page loads
function renderIcons() {
  createIcons({ icons });
}

document.addEventListener('DOMContentLoaded', () => {
  renderIcons();
});

document.addEventListener('turbo:load', () => {
  renderIcons();
  
  // Re-sync UI state for audio and reader on each turbo load
  if (window.audioEngine) {
    window.audioEngine.updateUI();
  }
  if (window.textReader) {
    window.textReader.applySettings();
  }
});
