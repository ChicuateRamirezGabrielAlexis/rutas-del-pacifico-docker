/**
 * FrameScrollytelling — Photorealistic 60 FPS Canvas 2D Scrollytelling Engine
 * Rutas del Pacífico | 100% Local WebP Assets (Zero 3D Primitives, Zero External URLs)
 */
(function () {
  'use strict';

  const DEFAULT_MANIFEST = {
    totalFrames: 100,
    width: 1600,
    height: 900,
    padLength: 3,
    pattern: 'assets/frames/frame_{index}.webp',
    keyframeIndexes: [0, 27, 49, 71, 94],
    masters: [
      'assets/renders/scene_01_highway.webp',
      'assets/renders/scene_02_xray_hud.webp',
      'assets/renders/scene_03_qr_cargo.webp',
      'assets/renders/scene_04_intermodal_hub.webp',
      'assets/renders/scene_05_flagship_fleet.webp',
    ],
  };

  const SCENE_META = [
    {
      counter: 'ESCENA 01 / 05',
      telemetry: 'GPS 24/7 • CORREDOR PACÍFICO • 98.4% PUNTUALIDAD',
      scrollAnchor: 0.0,
      desktopFocalX: 0.50,
      mobileFocalX: 0.62,
      focalY: 0.50,
    },
    {
      counter: 'ESCENA 02 / 05',
      telemetry: 'TELEMETRÍA ACTIVA • ESCANEO DE CARGA • 18.4 °C',
      scrollAnchor: 0.28,
      desktopFocalX: 0.50,
      mobileFocalX: 0.62,
      focalY: 0.50,
    },
    {
      counter: 'ESCENA 03 / 05',
      telemetry: 'TRAZABILIDAD QR • FOLIO RP-2026-8419 • VERIFICADO',
      scrollAnchor: 0.50,
      desktopFocalX: 0.52,
      mobileFocalX: 0.72,
      focalY: 0.50,
    },
    {
      counter: 'ESCENA 04 / 05',
      telemetry: 'HUB INTERMODAL • MAZATLÁN • CULIACÁN • GUADALAJARA',
      scrollAnchor: 0.72,
      desktopFocalX: 0.52,
      mobileFocalX: 0.65,
      focalY: 0.52,
    },
    {
      counter: 'ESCENA 05 / 05',
      telemetry: 'FLOTA INSIGNIA EURO VI • LISTA PARA DESPACHO',
      scrollAnchor: 0.95,
      desktopFocalX: 0.50,
      mobileFocalX: 0.62,
      focalY: 0.52,
    },
  ];

  const MAX_CONCURRENCY = 6;
  const LERP_FACTOR = 0.09;
  const POINTER_LERP = 0.08;
  const POINTER_RANGE_PX = 10;
  const DESKTOP_OVERSCAN = 1.03;
  const MOBILE_OVERSCAN = 1.0;

  function clamp(val, min, max) {
    return val < min ? min : val > max ? max : val;
  }

  function lerp(a, b, t) {
    return a + (b - a) * t;
  }

  function formatFrameUrl(manifest, zeroBasedIndex) {
    const padLen = manifest.padLength || 3;
    const padded = String(zeroBasedIndex + 1).padStart(padLen, '0');
    return manifest.pattern.replace('{index}', padded);
  }

  function loadDecodedImage(src) {
    return new Promise((resolve) => {
      const img = new Image();
      img.decoding = 'async';
      img.onload = function () {
        if (typeof img.decode === 'function') {
          img.decode().then(() => resolve(img)).catch(() => resolve(img));
        } else {
          resolve(img);
        }
      };
      img.onerror = function () {
        resolve(null);
      };
      img.src = src;
    });
  }

  class FrameScrollytelling {
    constructor(sectionEl) {
      this.section = sectionEl;
      this.viewportEl = document.getElementById('scrollyViewport');
      this.host = document.getElementById('scrollyCanvasHost');
      this.actNodes = Array.from(sectionEl.querySelectorAll('.scrolly-act'));
      this.chapterBtns = Array.from(sectionEl.querySelectorAll('[data-chapter-btn]'));
      this.counterEl = document.getElementById('scrollyActCounter');
      this.progressBarEl = document.getElementById('scrollyProgressBar');
      this.telemetryEl = document.getElementById('scrollyTelemetryTag');
      this.badgeEl = document.getElementById('scrollyEngineBadge');

      this.motionQuery = window.matchMedia('(prefers-reduced-motion: reduce)');
      this.finePointerQuery = window.matchMedia('(hover: hover) and (pointer: fine)');
      this.reducedMotion = this.motionQuery.matches;

      this.manifest = DEFAULT_MANIFEST;
      this.frames = [];
      this.masterImages = [];
      this.loadedCount = 0;

      this.targetProgress = 0;
      this.currentProgress = 0;
      this.activeAct = -1;

      this.targetPointerX = 0;
      this.targetPointerY = 0;
      this.currentPointerX = 0;
      this.currentPointerY = 0;

      this.isVisible = true;
      this.rafId = null;

      // Dirty-check cache so idle state costs ~0% CPU
      this.lastDrawnImg = null;
      this.lastDrawW = 0;
      this.lastDrawH = 0;
      this.lastShiftX = NaN;
      this.lastShiftY = NaN;
      this.lastFocalX = NaN;
      this.lastFadeAlpha = 1;

      // Reduced-motion smooth crossfade state
      this.fadeFromImg = null;
      this.fadeToImg = null;
      this.fadeStartTime = 0;
      this.fadeDurationMs = 180;

      this.canvas = document.createElement('canvas');
      this.canvas.className = 'block w-full h-full';
      this.canvas.setAttribute('aria-hidden', 'true');
      this.ctx = this.canvas.getContext('2d', { alpha: false });
      this.host.innerHTML = '';
      this.host.appendChild(this.canvas);

      this.viewportW = 0;
      this.viewportH = 0;
      this.dpr = 1;

      this.handleScroll = this.handleScroll.bind(this);
      this.handleResize = this.handleResize.bind(this);
      this.handlePointerMove = this.handlePointerMove.bind(this);
      this.handlePointerLeave = this.handlePointerLeave.bind(this);
      this.tick = this.tick.bind(this);
    }

    async init() {
      this.syncThemeAttribute();
      this.observeThemeChanges();
      this.resizeCanvas();
      this.bindEvents();
      this.observeVisibility();

      this.manifest = await this.fetchManifest();
      this.frames = new Array(this.manifest.totalFrames).fill(null);
      this.masterImages = new Array(this.manifest.masters.length).fill(null);

      this.updateScrollTarget();
      this.currentProgress = this.targetProgress;
      this.syncActHud(this.computeActIndex(this.currentProgress));
      this.updateProgressBar(this.currentProgress);

      if (this.reducedMotion) {
        this.section.dataset.renderEngine = 'photoreal-static';
        if (this.badgeEl) this.badgeEl.textContent = 'HD';
        await this.preloadMastersOnly();
      } else {
        this.section.dataset.renderEngine = 'photoreal-frames';
        if (this.badgeEl) this.badgeEl.textContent = 'HD';
        await this.preloadCriticalKeyframes();
        this.preloadRemainingFrames();
      }

      this.drawCurrentState(true);
      this.startLoop();

      window.__rpScrollyState = () => ({
        engine: this.section.dataset.renderEngine,
        totalFrames: this.reducedMotion ? this.masterImages.length : this.manifest.totalFrames,
        loadedCount: this.loadedCount,
        activeAct: this.activeAct,
        currentFrame: this.getCurrentFrameIndex(),
        progress: Number(this.currentProgress.toFixed(4)),
        reducedMotion: this.reducedMotion,
        theme: this.section.dataset.theme || 'dark',
      });
    }

    async fetchManifest() {
      try {
        const res = await fetch('assets/frames/manifest.json', { cache: 'default' });
        if (!res.ok) return DEFAULT_MANIFEST;
        const data = await res.json();
        if (!data || typeof data.totalFrames !== 'number' || data.totalFrames < 1) {
          return DEFAULT_MANIFEST;
        }
        return Object.assign({}, DEFAULT_MANIFEST, data);
      } catch (_err) {
        return DEFAULT_MANIFEST;
      }
    }

    async preloadMastersOnly() {
      const masters = this.manifest.masters || DEFAULT_MANIFEST.masters;
      const firstAct = this.computeActIndex(this.currentProgress);
      const firstImg = await loadDecodedImage(masters[firstAct] || masters[0]);
      if (firstImg) {
        this.masterImages[firstAct] = firstImg;
        this.loadedCount += 1;
        this.drawCurrentState(true);
      }
      await Promise.all(
        masters.map(async (url, idx) => {
          if (idx === firstAct) return;
          const img = await loadDecodedImage(url);
          if (img) {
            this.masterImages[idx] = img;
            this.loadedCount += 1;
            if (idx === this.activeAct) {
              this.drawCurrentState(true);
            }
          }
        })
      );
    }

    async preloadCriticalKeyframes() {
      const total = this.manifest.totalFrames;
      const anchors = Array.isArray(this.manifest.keyframeIndexes)
        ? this.manifest.keyframeIndexes
        : [0, 27, 49, 71, 94];

      // Always prioritize the frame currently under the user's scroll position first
      const initialIdx = this.getCurrentFrameIndex();
      const ordered = [initialIdx, 0, total - 1, ...anchors].filter(
        (idx, pos, arr) => idx >= 0 && idx < total && arr.indexOf(idx) === pos
      );

      // Paint initial frame as soon as it finishes decoding
      const firstIdx = ordered[0];
      const firstImg = await loadDecodedImage(formatFrameUrl(this.manifest, firstIdx));
      if (firstImg) {
        this.frames[firstIdx] = firstImg;
        this.loadedCount += 1;
        this.drawCurrentState(true);
      } else {
        // Fallback to local master render if frame sequence was removed
        const masterUrl = (this.manifest.masters || DEFAULT_MANIFEST.masters)[0];
        const fallbackImg = await loadDecodedImage(masterUrl);
        if (fallbackImg) {
          this.frames[0] = fallbackImg;
          this.loadedCount += 1;
          this.drawCurrentState(true);
        }
      }

      // Load remaining anchor keyframes in parallel (<= 5 requests)
      const restAnchors = ordered.slice(1);
      await Promise.all(
        restAnchors.map(async (idx) => {
          if (this.frames[idx]) return;
          const img = await loadDecodedImage(formatFrameUrl(this.manifest, idx));
          if (img) {
            this.frames[idx] = img;
            this.loadedCount += 1;
          }
        })
      );
    }

    preloadRemainingFrames() {
      const total = this.manifest.totalFrames;
      const queue = [];

      // Interleave even frames first for fast progressive scrubbing, then odd frames
      for (let step = 2; step >= 1; step -= 1) {
        for (let i = 0; i < total; i += step) {
          if (step === 1 && i % 2 === 0) continue;
          if (!this.frames[i]) {
            queue.push(i);
          }
        }
      }

      let cursor = 0;
      const worker = async () => {
        while (cursor < queue.length) {
          const idx = queue[cursor];
          cursor += 1;
          if (this.frames[idx]) continue;
          const img = await loadDecodedImage(formatFrameUrl(this.manifest, idx));
          if (img) {
            this.frames[idx] = img;
            this.loadedCount += 1;
            if (idx === this.getCurrentFrameIndex()) {
              this.drawCurrentState(true);
            }
          }
        }
      };

      const workers = Math.min(MAX_CONCURRENCY, queue.length);
      for (let w = 0; w < workers; w += 1) {
        worker();
      }
    }

    resolveNearestFrame(targetIndex) {
      if (this.frames[targetIndex]) return this.frames[targetIndex];
      const total = this.frames.length;
      for (let offset = 1; offset < total; offset += 1) {
        if (targetIndex - offset >= 0 && this.frames[targetIndex - offset]) {
          return this.frames[targetIndex - offset];
        }
        if (targetIndex + offset < total && this.frames[targetIndex + offset]) {
          return this.frames[targetIndex + offset];
        }
      }
      return null;
    }

    resolveMasterForAct(actIndex) {
      if (this.masterImages[actIndex]) return this.masterImages[actIndex];
      for (let i = 0; i < this.masterImages.length; i += 1) {
        if (this.masterImages[i]) return this.masterImages[i];
      }
      return null;
    }

    getCurrentFrameIndex() {
      const total = this.manifest.totalFrames;
      return clamp(Math.round(this.currentProgress * (total - 1)), 0, total - 1);
    }

    computeActIndex(progress) {
      if (progress < 0.2) return 0;
      if (progress < 0.4) return 1;
      if (progress < 0.6) return 2;
      if (progress < 0.8) return 3;
      return 4;
    }

    computeFocalPoint(progress) {
      const isPortraitOrNarrow = this.viewportW < 1024;
      const scaled = clamp(progress, 0, 1) * (SCENE_META.length - 1);
      const low = Math.floor(scaled);
      const high = Math.min(SCENE_META.length - 1, low + 1);
      const frac = scaled - low;

      const xKey = isPortraitOrNarrow ? 'mobileFocalX' : 'desktopFocalX';
      return {
        focalX: lerp(SCENE_META[low][xKey], SCENE_META[high][xKey], frac),
        focalY: lerp(SCENE_META[low].focalY, SCENE_META[high].focalY, frac),
      };
    }

    syncThemeAttribute() {
      const isDark = document.documentElement.classList.contains('dark');
      this.section.dataset.theme = isDark ? 'dark' : 'light';
    }

    observeThemeChanges() {
      const observer = new MutationObserver(() => {
        this.syncThemeAttribute();
      });
      observer.observe(document.documentElement, {
        attributes: true,
        attributeFilter: ['class'],
      });
    }

    observeVisibility() {
      if (typeof IntersectionObserver !== 'function') return;
      const io = new IntersectionObserver(
        (entries) => {
          const entry = entries[0];
          this.isVisible = Boolean(entry && entry.isIntersecting);
          if (this.isVisible) {
            this.updateScrollTarget();
            this.startLoop();
          } else {
            this.stopLoop();
          }
        },
        { rootMargin: '120px 0px' }
      );
      io.observe(this.section);
    }

    bindEvents() {
      window.addEventListener('scroll', this.handleScroll, { passive: true });
      window.addEventListener('resize', this.handleResize, { passive: true });

      if (this.finePointerQuery.matches && !this.reducedMotion) {
        this.section.addEventListener('pointermove', this.handlePointerMove, { passive: true });
        this.section.addEventListener('pointerleave', this.handlePointerLeave, { passive: true });
      }

      this.chapterBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
          const actIdx = Number(btn.getAttribute('data-chapter-btn') || '0');
          this.scrollToAct(actIdx);
        });
      });

      if (typeof this.motionQuery.addEventListener === 'function') {
        this.motionQuery.addEventListener('change', (ev) => {
          this.reducedMotion = ev.matches;
          if (this.reducedMotion) {
            this.targetPointerX = 0;
            this.targetPointerY = 0;
            this.currentPointerX = 0;
            this.currentPointerY = 0;
            this.section.dataset.renderEngine = 'photoreal-static';
            this.preloadMastersOnly();
          } else {
            this.section.dataset.renderEngine = 'photoreal-frames';
            this.preloadCriticalKeyframes().then(() => this.preloadRemainingFrames());
          }
          this.drawCurrentState(true);
        });
      }
    }

    getScrollMetrics() {
      const rect = this.section.getBoundingClientRect();
      const stickyTop = this.viewportEl
        ? parseFloat(window.getComputedStyle(this.viewportEl).top) || 0
        : 0;
      const viewportHeight = this.viewportEl
        ? this.viewportEl.offsetHeight || Math.max(1, window.innerHeight - stickyTop)
        : Math.max(1, window.innerHeight - stickyTop);
      const scrollable = Math.max(1, this.section.offsetHeight - viewportHeight);
      return { rect, stickyTop, scrollable };
    }

    scrollToAct(actIdx) {
      const meta = SCENE_META[clamp(actIdx, 0, SCENE_META.length - 1)];
      const { rect, stickyTop, scrollable } = this.getScrollMetrics();
      const sectionTopDoc = window.scrollY + rect.top;
      const targetY = Math.max(
        0,
        Math.round(sectionTopDoc - stickyTop + meta.scrollAnchor * scrollable)
      );
      window.scrollTo({
        top: targetY,
        behavior: this.reducedMotion ? 'auto' : 'smooth',
      });
    }

    handleScroll() {
      this.updateScrollTarget();
      if (this.reducedMotion) {
        this.currentProgress = this.targetProgress;
        const nextAct = this.computeActIndex(this.currentProgress);
        if (nextAct !== this.activeAct) {
          const prevImg = this.lastDrawnImg;
          this.syncActHud(nextAct);
          const nextImg = this.resolveMasterForAct(nextAct);
          if (prevImg && nextImg && prevImg !== nextImg) {
            this.fadeFromImg = prevImg;
            this.fadeToImg = nextImg;
            this.fadeStartTime = performance.now();
            this.startLoop();
          } else {
            this.drawCurrentState(true);
          }
        }
        this.updateProgressBar(this.currentProgress);
      } else if (this.isVisible && this.rafId === null) {
        this.startLoop();
      }
    }

    updateScrollTarget() {
      const { rect, stickyTop, scrollable } = this.getScrollMetrics();
      const scrolled = clamp(stickyTop - rect.top, 0, scrollable);
      this.targetProgress = scrolled / scrollable;
    }

    handlePointerMove(ev) {
      if (this.reducedMotion || this.viewportW < 1024) return;
      const nx = (ev.clientX / Math.max(1, window.innerWidth)) * 2 - 1;
      const ny = (ev.clientY / Math.max(1, window.innerHeight)) * 2 - 1;
      this.targetPointerX = clamp(-nx * POINTER_RANGE_PX, -POINTER_RANGE_PX, POINTER_RANGE_PX);
      this.targetPointerY = clamp(-ny * POINTER_RANGE_PX, -POINTER_RANGE_PX, POINTER_RANGE_PX);
      if (this.isVisible && this.rafId === null) {
        this.startLoop();
      }
    }

    handlePointerLeave() {
      this.targetPointerX = 0;
      this.targetPointerY = 0;
      if (this.isVisible && this.rafId === null) {
        this.startLoop();
      }
    }

    handleResize() {
      this.resizeCanvas();
      this.updateScrollTarget();
      this.drawCurrentState(true);
    }

    resizeCanvas() {
      const width = Math.max(1, Math.round(this.host.clientWidth || window.innerWidth));
      const height = Math.max(1, Math.round(this.host.clientHeight || window.innerHeight));
      const maxDpr = width < 768 ? 1.5 : 2;
      const dpr = Math.min(window.devicePixelRatio || 1, maxDpr);

      this.viewportW = width;
      this.viewportH = height;
      this.dpr = dpr;

      const pixelW = Math.round(width * dpr);
      const pixelH = Math.round(height * dpr);
      if (this.canvas.width !== pixelW || this.canvas.height !== pixelH) {
        this.canvas.width = pixelW;
        this.canvas.height = pixelH;
        this.ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        this.ctx.imageSmoothingEnabled = true;
        this.ctx.imageSmoothingQuality = 'high';
        this.lastDrawW = 0;
        this.lastDrawH = 0;
      }
    }

    syncActHud(actIdx) {
      if (actIdx === this.activeAct) return;
      this.activeAct = actIdx;
      this.section.dataset.activeAct = String(actIdx);

      const meta = SCENE_META[actIdx] || SCENE_META[0];
      if (this.counterEl) this.counterEl.textContent = meta.counter;
      if (this.telemetryEl) this.telemetryEl.textContent = meta.telemetry;

      this.actNodes.forEach((node) => {
        const isCurrent = Number(node.getAttribute('data-act')) === actIdx;
        node.setAttribute('data-active', isCurrent ? 'true' : 'false');
        node.setAttribute('aria-hidden', isCurrent ? 'false' : 'true');
      });

      this.chapterBtns.forEach((btn) => {
        const isCurrent = Number(btn.getAttribute('data-chapter-btn')) === actIdx;
        btn.setAttribute('data-active', isCurrent ? 'true' : 'false');
        btn.setAttribute('aria-pressed', isCurrent ? 'true' : 'false');
      });
    }

    updateProgressBar(progress) {
      if (!this.progressBarEl) return;
      const scale = clamp(0.06 + progress * 0.94, 0.06, 1);
      this.progressBarEl.style.transform = `scaleX(${scale.toFixed(4)})`;
    }

    drawImageCover(img, focalX, focalY, overscan, shiftX, shiftY, alpha) {
      if (!img || !img.naturalWidth || !img.naturalHeight) return;
      const cw = this.viewportW;
      const ch = this.viewportH;
      const iw = img.naturalWidth;
      const ih = img.naturalHeight;

      const scale = Math.max(cw / iw, ch / ih) * overscan;
      const drawW = iw * scale;
      const drawH = ih * scale;

      const rawX = (cw - drawW) * focalX + shiftX;
      const rawY = (ch - drawH) * focalY + shiftY;
      const dx = clamp(rawX, Math.min(0, cw - drawW), 0);
      const dy = clamp(rawY, Math.min(0, ch - drawH), 0);

      this.ctx.save();
      this.ctx.globalAlpha = alpha;
      this.ctx.drawImage(img, dx, dy, drawW, drawH);
      this.ctx.restore();
    }

    drawCurrentState(force) {
      const cw = this.viewportW;
      const ch = this.viewportH;
      if (cw <= 0 || ch <= 0) return;

      const isDesktop = cw >= 1024;
      const overscan = !this.reducedMotion && isDesktop ? DESKTOP_OVERSCAN : MOBILE_OVERSCAN;
      const shiftX = !this.reducedMotion && isDesktop ? this.currentPointerX : 0;
      const shiftY = !this.reducedMotion && isDesktop ? this.currentPointerY : 0;
      const { focalX, focalY } = this.computeFocalPoint(this.currentProgress);

      if (this.reducedMotion) {
        const now = performance.now();
        if (this.fadeFromImg && this.fadeToImg) {
          const t = clamp((now - this.fadeStartTime) / this.fadeDurationMs, 0, 1);
          this.ctx.fillStyle = '#060B14';
          this.ctx.fillRect(0, 0, cw, ch);
          this.drawImageCover(this.fadeFromImg, focalX, focalY, 1, 0, 0, 1);
          this.drawImageCover(this.fadeToImg, focalX, focalY, 1, 0, 0, t);
          this.lastDrawnImg = this.fadeToImg;
          this.lastFadeAlpha = t;
          if (t >= 1) {
            this.fadeFromImg = null;
            this.fadeToImg = null;
          }
          return;
        }

        const masterImg = this.resolveMasterForAct(Math.max(0, this.activeAct));
        if (!masterImg) return;
        if (
          !force &&
          masterImg === this.lastDrawnImg &&
          cw === this.lastDrawW &&
          ch === this.lastDrawH
        ) {
          return;
        }
        this.ctx.fillStyle = '#060B14';
        this.ctx.fillRect(0, 0, cw, ch);
        this.drawImageCover(masterImg, focalX, focalY, 1, 0, 0, 1);
        this.lastDrawnImg = masterImg;
        this.lastDrawW = cw;
        this.lastDrawH = ch;
        return;
      }

      const frameIndex = this.getCurrentFrameIndex();
      const img = this.resolveNearestFrame(frameIndex);
      if (!img) return;

      const sizeChanged = cw !== this.lastDrawW || ch !== this.lastDrawH;
      const imgChanged = img !== this.lastDrawnImg;
      const shiftChanged =
        Math.abs(shiftX - this.lastShiftX) > 0.2 ||
        Math.abs(shiftY - this.lastShiftY) > 0.2 ||
        Math.abs(focalX - this.lastFocalX) > 0.002;

      if (!force && !sizeChanged && !imgChanged && !shiftChanged) {
        return;
      }

      this.ctx.fillStyle = '#060B14';
      this.ctx.fillRect(0, 0, cw, ch);
      this.drawImageCover(img, focalX, focalY, overscan, shiftX, shiftY, 1);

      this.lastDrawnImg = img;
      this.lastDrawW = cw;
      this.lastDrawH = ch;
      this.lastShiftX = shiftX;
      this.lastShiftY = shiftY;
      this.lastFocalX = focalX;
    }

    startLoop() {
      if (this.rafId !== null) return;
      this.rafId = requestAnimationFrame(this.tick);
    }

    stopLoop() {
      if (this.rafId !== null) {
        cancelAnimationFrame(this.rafId);
        this.rafId = null;
      }
    }

    tick() {
      this.rafId = null;
      if (!this.isVisible) return;

      if (this.reducedMotion) {
        if (this.fadeFromImg && this.fadeToImg) {
          this.drawCurrentState(true);
          if (this.fadeFromImg && this.fadeToImg) {
            this.startLoop();
          }
        }
        return;
      }

      const progressDiff = this.targetProgress - this.currentProgress;
      if (Math.abs(progressDiff) > 0.0004) {
        this.currentProgress += progressDiff * LERP_FACTOR;
      } else {
        this.currentProgress = this.targetProgress;
      }

      const pxDiff = this.targetPointerX - this.currentPointerX;
      const pyDiff = this.targetPointerY - this.currentPointerY;
      if (Math.abs(pxDiff) > 0.08) {
        this.currentPointerX += pxDiff * POINTER_LERP;
      } else {
        this.currentPointerX = this.targetPointerX;
      }
      if (Math.abs(pyDiff) > 0.08) {
        this.currentPointerY += pyDiff * POINTER_LERP;
      } else {
        this.currentPointerY = this.targetPointerY;
      }

      this.syncActHud(this.computeActIndex(this.currentProgress));
      this.updateProgressBar(this.currentProgress);
      this.drawCurrentState(false);

      // Keep RAF alive only while easing toward target; sleep completely when settled
      const stillMoving =
        Math.abs(this.targetProgress - this.currentProgress) > 0.0004 ||
        Math.abs(this.targetPointerX - this.currentPointerX) > 0.08 ||
        Math.abs(this.targetPointerY - this.currentPointerY) > 0.08;

      if (stillMoving) {
        this.startLoop();
      }
    }
  }

  function boot() {
    const sectionEl = document.getElementById('inicio');
    if (!sectionEl || !document.getElementById('scrollyCanvasHost')) return;
    const engine = new FrameScrollytelling(sectionEl);
    engine.init();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }
})();
