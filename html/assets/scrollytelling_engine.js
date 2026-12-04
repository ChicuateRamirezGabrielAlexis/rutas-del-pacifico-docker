import { CanvasFallbackRenderer } from './canvas_fallback_renderer.js';
import { SceneDirector } from './scene_director.js';

const THREE_CDN_URL = 'https://cdn.jsdelivr.net/npm/three@0.160.0/build/three.module.js';

const ACT_TELEMETRY = [
  'GPS 24/7 • CORREDOR PACÍFICO • 98.4% PUNTUALIDAD',
  'RAYOS X TELEMETRÍA • SENSORES INTERNOS ACTIVOS',
  'TRAZABILIDAD QR • FOLIO RP-2026-8419 • 18.4 °C',
  'HUB INTERMODAL • MAZATLÁN – CULIACÁN – MOCHIS – GDL',
  'FLOTA INSIGNIA EURO VI • CONTROL TOTAL 24/7',
];

const ACT_SCROLL_TARGETS = [0.02, 0.28, 0.50, 0.72, 0.94];

function clamp(v, min, max) {
  return Math.max(min, Math.min(max, v));
}

function loadThreeWithTimeout(timeoutMs = 2500) {
  return new Promise((resolve, reject) => {
    let settled = false;
    const timer = setTimeout(() => {
      if (!settled) {
        settled = true;
        reject(new Error('Three.js CDN timeout'));
      }
    }, timeoutMs);

    import(THREE_CDN_URL)
      .then((mod) => {
        if (!settled) {
          settled = true;
          clearTimeout(timer);
          resolve(mod);
        }
      })
      .catch((err) => {
        if (!settled) {
          settled = true;
          clearTimeout(timer);
          reject(err);
        }
      });
  });
}

class ScrollytellingEngine {
  constructor() {
    this.section = document.getElementById('inicio');
    this.viewport = document.getElementById('scrollyViewport');
    this.canvasHost = document.getElementById('scrollyCanvasHost');
    if (!this.section || !this.viewport || !this.canvasHost) return;

    this.actElements = Array.from(document.querySelectorAll('.scrolly-act'));
    this.chapterBtns = Array.from(document.querySelectorAll('[data-chapter-btn]'));
    this.counterEl = document.getElementById('scrollyActCounter');
    this.telemetryEl = document.getElementById('scrollyTelemetryTag');
    this.progressBarEl = document.getElementById('scrollyProgressBar');
    this.engineBadgeEl = document.getElementById('scrollyEngineBadge');

    this.prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    this.hasFinePointer = window.matchMedia('(hover: hover) and (pointer: fine)').matches;

    this.targetProgress = 0;
    this.smoothProgress = 0;
    this.activeAct = -1;
    this.isVisible = true;
    this.rafId = null;
    this.startTime = performance.now();

    this.targetPointer = { x: 0, y: 0 };
    this.smoothPointer = { x: 0, y: 0 };

    this.renderer = null;
    this.renderMode = 'none';

    this._bindEvents();
    this._syncScrollTarget();
    this.smoothProgress = this.targetProgress;
    this._updateHud(this.smoothProgress);
    this._bootRenderer();
  }

  _createFreshCanvas() {
    this.canvasHost.innerHTML = '';
    const canvas = document.createElement('canvas');
    canvas.id = 'scrollyCanvas';
    canvas.className = 'absolute inset-0 w-full h-full block';
    canvas.setAttribute('aria-hidden', 'true');
    this.canvasHost.appendChild(canvas);
    return canvas;
  }

  _isDarkTheme() {
    return document.documentElement.classList.contains('dark');
  }

  async _bootRenderer() {
    const w = this.viewport.clientWidth || window.innerWidth;
    const h = Math.max(1, this.viewport.clientHeight || window.innerHeight);

    // Mount HD Canvas 2D immediately so frame 0 is never blank
    this._mountFallback(w, h);
    this._startLoop();

    // Upgrade seamlessly to Three.js WebGL when available and motion is allowed
    try {
      const THREE = await loadThreeWithTimeout(2500);
      const glCanvas = document.createElement('canvas');
      glCanvas.id = 'scrollyCanvas';
      glCanvas.className = 'absolute inset-0 w-full h-full block';
      glCanvas.setAttribute('aria-hidden', 'true');

      const director = new SceneDirector(THREE, glCanvas);
      director.setTheme(this._isDarkTheme());
      director.resize(w, h);

      if (this.renderer && this.renderer.dispose) {
        this.renderer.dispose();
      }
      this.canvasHost.innerHTML = '';
      this.canvasHost.appendChild(glCanvas);
      this.renderer = director;
      this.renderMode = 'webgl';
      this.section.dataset.renderEngine = 'webgl';
      if (this.engineBadgeEl) this.engineBadgeEl.textContent = 'MOTOR 3D WEBGL';

      // Render immediately at current scroll progress
      this.renderer.render(this.smoothProgress, (performance.now() - this.startTime) / 1000, this.smoothPointer, this.prefersReduced);
    } catch (_) {
      // Offline CDN or no WebGL: stay silently on Canvas 2D HD with zero console errors
      this.section.dataset.renderEngine = 'canvas2d';
      if (this.engineBadgeEl) this.engineBadgeEl.textContent = 'MOTOR 2D HD';
    }
  }

  _mountFallback(w, h) {
    const canvas2d = this._createFreshCanvas();
    this.renderer = new CanvasFallbackRenderer(canvas2d);
    this.renderer.setTheme(this._isDarkTheme());
    this.renderer.resize(w, h);
    this.renderMode = 'canvas2d';
    this.section.dataset.renderEngine = 'canvas2d';
    if (this.engineBadgeEl) this.engineBadgeEl.textContent = 'MOTOR 2D HD';
  }

  _bindEvents() {
    window.addEventListener('scroll', () => this._syncScrollTarget(), { passive: true });
    window.addEventListener('resize', () => this._handleResize(), { passive: true });

    if (this.hasFinePointer && !this.prefersReduced) {
      this.viewport.addEventListener('pointermove', (e) => {
        const rect = this.viewport.getBoundingClientRect();
        this.targetPointer.x = ((e.clientX - rect.left) / rect.width - 0.5) * 2;
        this.targetPointer.y = ((e.clientY - rect.top) / rect.height - 0.5) * 2;
      });
      this.viewport.addEventListener('pointerleave', () => {
        this.targetPointer.x = 0;
        this.targetPointer.y = 0;
      });
    }

    // Chapter pills 01-05 smooth scroll navigation
    this.chapterBtns.forEach((btn) => {
      btn.addEventListener('click', () => {
        const actIndex = parseInt(btn.dataset.chapterBtn || '0', 10);
        const pct = ACT_SCROLL_TARGETS[actIndex] ?? 0;
        const rect = this.section.getBoundingClientRect();
        const sectionTop = window.scrollY + rect.top;
        const scrollable = Math.max(1, this.section.offsetHeight - window.innerHeight);
        const destY = sectionTop + pct * scrollable;
        window.scrollTo({
          top: Math.round(destY),
          behavior: this.prefersReduced ? 'auto' : 'smooth',
        });
      });
    });

    // Pause rAF when Hero 400vh section leaves viewport to preserve GPU/battery
    if ('IntersectionObserver' in window) {
      const io = new IntersectionObserver(
        (entries) => {
          this.isVisible = entries[0]?.isIntersecting ?? true;
          if (this.isVisible) {
            this._startLoop();
          } else {
            this._stopLoop();
          }
        },
        { rootMargin: '120px 0px' }
      );
      io.observe(this.section);
    }

    // Sync Light/Dark mode dynamically via MutationObserver on <html class="dark">
    const themeObserver = new MutationObserver(() => {
      const dark = this._isDarkTheme();
      if (this.renderer) {
        this.renderer.setTheme(dark);
      }
      this._syncViewportThemeClasses(dark);
    });
    themeObserver.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
    this._syncViewportThemeClasses(this._isDarkTheme());
  }

  _syncViewportThemeClasses(isDark) {
    this.section.dataset.theme = isDark ? 'dark' : 'light';
  }

  _syncScrollTarget() {
    const rect = this.section.getBoundingClientRect();
    const scrollable = Math.max(1, this.section.offsetHeight - window.innerHeight);
    this.targetProgress = clamp(-rect.top / scrollable, 0, 1);
  }

  _handleResize() {
    this._syncScrollTarget();
    if (!this.renderer) return;
    const w = this.viewport.clientWidth || window.innerWidth;
    const h = Math.max(1, this.viewport.clientHeight || window.innerHeight);
    this.renderer.resize(w, h);
  }

  _updateHud(progress) {
    const actIdx = clamp(Math.floor(progress * 5), 0, 4);

    if (this.progressBarEl) {
      const visualScale = Math.max(0.06, progress);
      this.progressBarEl.style.transform = `scaleX(${visualScale.toFixed(3)})`;
    }

    if (actIdx !== this.activeAct) {
      this.activeAct = actIdx;
      this.section.dataset.activeAct = String(actIdx);

      this.actElements.forEach((el) => {
        const isCurrent = parseInt(el.dataset.act || '-1', 10) === actIdx;
        el.dataset.active = isCurrent ? 'true' : 'false';
        el.setAttribute('aria-hidden', String(!isCurrent));
      });

      this.chapterBtns.forEach((btn) => {
        const isCurrent = parseInt(btn.dataset.chapterBtn || '-1', 10) === actIdx;
        btn.setAttribute('aria-pressed', String(isCurrent));
        btn.dataset.active = isCurrent ? 'true' : 'false';
      });

      if (this.counterEl) {
        this.counterEl.textContent = `ACTO 0${actIdx + 1} / 05`;
      }
      if (this.telemetryEl) {
        this.telemetryEl.textContent = ACT_TELEMETRY[actIdx] || ACT_TELEMETRY[0];
      }
    }
  }

  _startLoop() {
    if (this.rafId !== null) return;
    const tick = (now) => {
      if (!this.isVisible) {
        this.rafId = null;
        return;
      }
      this.rafId = requestAnimationFrame(tick);

      if (this.prefersReduced) {
        this.smoothProgress = this.targetProgress;
        this.smoothPointer.x = 0;
        this.smoothPointer.y = 0;
      } else {
        this.smoothProgress += (this.targetProgress - this.smoothProgress) * 0.085;
        this.smoothPointer.x += (this.targetPointer.x - this.smoothPointer.x) * 0.08;
        this.smoothPointer.y += (this.targetPointer.y - this.smoothPointer.y) * 0.08;
      }

      this._updateHud(this.smoothProgress);

      if (this.renderer) {
        const elapsed = (now - this.startTime) / 1000;
        this.renderer.render(this.smoothProgress, elapsed, this.smoothPointer, this.prefersReduced);
      }
    };
    this.rafId = requestAnimationFrame(tick);
  }

  _stopLoop() {
    if (this.rafId !== null) {
      cancelAnimationFrame(this.rafId);
      this.rafId = null;
    }
  }
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', () => new ScrollytellingEngine());
} else {
  new ScrollytellingEngine();
}
