import Alpine from 'alpinejs';
import './style.css';

window.bookingApp = function bookingApp() {
  const apiBaseUrl = import.meta.env.VITE_API_BASE_URL || 'http://localhost:8080';

  return {
    apiBaseUrl,
    health: null,
    error: null,

    async checkHealth() {
      this.health = null;
      this.error = null;

      try {
        const res = await fetch(`${this.apiBaseUrl}/api/health`);
        if (!res.ok) throw new Error(`API returned ${res.status}`);
        this.health = await res.json();
      } catch (err) {
        this.error = err instanceof Error ? err.message : String(err);
      }
    },
  };
};

window.Alpine = Alpine;
Alpine.start();
