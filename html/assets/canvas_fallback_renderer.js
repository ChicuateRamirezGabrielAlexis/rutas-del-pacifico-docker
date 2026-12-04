/**
 * Zero-dependency HD Canvas 2D renderer for Rutas del Pacifico scrollytelling.
 * Mirrors all 5 acts smoothly when WebGL is unavailable or CDN is offline.
 */
export class CanvasFallbackRenderer {
  constructor(canvas) {
    this.canvas = canvas;
    this.ctx = canvas.getContext('2d');
    this.width = 1;
    this.height = 1;
    this.dpr = 1;
    this.isDark = true;
    this.resize(canvas.clientWidth || window.innerWidth, canvas.clientHeight || window.innerHeight);
  }

  resize(width, height) {
    const isMobile = width < 768;
    this.dpr = Math.min(window.devicePixelRatio || 1, isMobile ? 1.5 : 2);
    this.width = Math.max(1, width);
    this.height = Math.max(1, height);
    this.canvas.width = Math.round(this.width * this.dpr);
    this.canvas.height = Math.round(this.height * this.dpr);
  }

  setTheme(isDark) {
    this.isDark = Boolean(isDark);
  }

  render(progress, elapsed, pointer) {
    const ctx = this.ctx;
    if (!ctx) return;

    const w = this.width;
    const h = this.height;
    const isMobile = w < 768;

    ctx.save();
    ctx.scale(this.dpr, this.dpr);

    // Theme-aware architectural backdrop (acts 02-03 stay deep telemetry dark for cyan legibility)
    const telemetryFocus = progress > 0.16 && progress < 0.66;
    const darkBg = this.isDark || telemetryFocus;
    ctx.fillStyle = darkBg ? '#060B14' : '#E8EEF5';
    ctx.fillRect(0, 0, w, h);

    // Subtle technical grid
    const gridGap = isMobile ? 42 : 56;
    ctx.strokeStyle = darkBg ? 'rgba(56, 189, 248, 0.06)' : 'rgba(15, 23, 42, 0.06)';
    ctx.lineWidth = 1;
    const pxOff = (pointer?.x || 0) * -18;
    const pyOff = (pointer?.y || 0) * -12;
    ctx.beginPath();
    for (let x = (pxOff % gridGap); x < w; x += gridGap) {
      ctx.moveTo(x, 0);
      ctx.lineTo(x, h);
    }
    for (let y = (pyOff % gridGap); y < h; y += gridGap) {
      ctx.moveTo(0, y);
      ctx.lineTo(w, y);
    }
    ctx.stroke();

    // Anchor visual composition to the right on desktop so left-aligned HUD copy stays unobstructed
    const cx = isMobile ? w * 0.5 : w * 0.67 + (pointer?.x || 0) * 16;
    const cy = isMobile ? h * 0.62 : h * 0.52 + (pointer?.y || 0) * 10;

    if (progress < 0.22) {
      this._drawHighwayAct(ctx, cx, cy, w, h, elapsed, darkBg, 1 - Math.max(0, (progress - 0.16) / 0.06));
    } else if (progress < 0.42) {
      const local = (progress - 0.22) / 0.20;
      this._drawXrayAct(ctx, cx, cy, elapsed, local);
    } else if (progress < 0.62) {
      const local = (progress - 0.42) / 0.20;
      this._drawQrAct(ctx, cx, cy, elapsed, local);
    } else if (progress < 0.82) {
      const local = (progress - 0.62) / 0.20;
      this._drawHubAct(ctx, cx, cy, elapsed, local, darkBg);
    } else {
      const local = (progress - 0.82) / 0.18;
      this._drawFlagshipAct(ctx, cx, cy, elapsed, local, darkBg);
    }

    ctx.restore();
  }

  _drawHighwayAct(ctx, cx, cy, w, h, elapsed, darkBg, alpha) {
    ctx.save();
    ctx.globalAlpha = Math.max(0.15, alpha);

    // Perspective highway plane
    const horizonY = cy - 95;
    ctx.fillStyle = darkBg ? '#0B1324' : '#CBD5E1';
    ctx.beginPath();
    ctx.moveTo(cx - 420, h);
    ctx.lineTo(cx - 75, horizonY);
    ctx.lineTo(cx + 75, horizonY);
    ctx.lineTo(cx + 420, h);
    ctx.closePath();
    ctx.fill();

    // Animated lane markers
    ctx.strokeStyle = '#38BDF8';
    ctx.lineWidth = 3;
    ctx.setLineDash([22, 24]);
    ctx.lineDashOffset = -(elapsed * 95) % 46;
    ctx.beginPath();
    ctx.moveTo(cx, horizonY + 8);
    ctx.lineTo(cx, h);
    ctx.stroke();
    ctx.setLineDash([]);

    // Stylized sleek flagship unit silhouette
    this._drawUnitProfile(ctx, cx, cy + 12, 1.0, false, darkBg);
    ctx.restore();
  }

  _drawXrayAct(ctx, cx, cy, elapsed, local) {
    ctx.save();
    // Holographic wireframe coach/cargo unit
    this._drawUnitProfile(ctx, cx, cy + 10, 1.08 + local * 0.08, true, true);

    // Animated cyan laser scanline
    const scanX = cx - 190 + ((elapsed * 140) % 380);
    ctx.strokeStyle = '#38BDF8';
    ctx.lineWidth = 2.5;
    ctx.beginPath();
    ctx.moveTo(scanX, cy - 110);
    ctx.lineTo(scanX, cy + 95);
    ctx.stroke();

    // Telemetry GPS nodes inside hull
    const nodes = [
      { x: cx - 105, y: cy - 12, label: 'TEMP 18.4°C' },
      { x: cx + 10, y: cy - 32, label: 'GPS LOCK 24/7' },
      { x: cx + 115, y: cy + 6, label: 'CARGA 1,480 KG' },
    ];
    nodes.forEach((n, idx) => {
      const pulse = 5 + Math.sin(elapsed * 4 + idx) * 2.5;
      ctx.strokeStyle = 'rgba(56, 189, 248, 0.55)';
      ctx.lineWidth = 1.5;
      ctx.beginPath();
      ctx.arc(n.x, n.y, pulse + 6, 0, Math.PI * 2);
      ctx.stroke();

      ctx.fillStyle = '#38BDF8';
      ctx.beginPath();
      ctx.arc(n.x, n.y, 4, 0, Math.PI * 2);
      ctx.fill();

      ctx.fillStyle = '#E2E8F0';
      ctx.font = '600 10px "Plus Jakarta Sans", system-ui, sans-serif';
      ctx.fillText(n.label, n.x - 32, n.y - 14);
    });
    ctx.restore();
  }

  _drawQrAct(ctx, cx, cy, elapsed, local) {
    ctx.save();
    const scale = 0.92 + local * 0.12;
    ctx.translate(cx, cy);
    ctx.scale(scale, scale);

    // Illuminated digital cargo crate + QR label
    ctx.fillStyle = '#0F172A';
    ctx.strokeStyle = '#38BDF8';
    ctx.lineWidth = 2;
    ctx.beginPath();
    ctx.roundRect(-145, -110, 290, 220, 14);
    ctx.fill();
    ctx.stroke();

    // Crisp deterministic QR matrix
    const qrX = -118;
    const qrY = -72;
    const cell = 11;
    const pattern = [
      '11111010111',
      '10001001101',
      '10101011001',
      '10001000101',
      '11111010111',
      '00000011000',
      '10110100110',
      '01001011001',
      '11111010101',
      '10001001010',
      '11111011101',
    ];
    ctx.fillStyle = '#FFFFFF';
    ctx.fillRect(qrX - 8, qrY - 8, pattern.length * cell + 16, pattern.length * cell + 16);
    ctx.fillStyle = '#060B14';
    pattern.forEach((row, r) => {
      for (let c = 0; c < row.length; c++) {
        if (row[c] === '1') {
          ctx.fillRect(qrX + c * cell, qrY + r * cell, cell - 1, cell - 1);
        }
      }
    });

    // Scanning beam over QR
    const beamY = qrY + ((elapsed * 65) % (pattern.length * cell));
    ctx.fillStyle = 'rgba(56, 189, 248, 0.45)';
    ctx.fillRect(qrX - 8, beamY, pattern.length * cell + 16, 3);

    // Traceability metadata
    ctx.fillStyle = '#38BDF8';
    ctx.font = '700 11px "Plus Jakarta Sans", system-ui, sans-serif';
    ctx.fillText('ETIQUETA DIGITAL QR', 22, -56);
    ctx.fillStyle = '#FFFFFF';
    ctx.font = '700 15px "Plus Jakarta Sans", system-ui, sans-serif';
    ctx.fillText('RP-2026-8419', 22, -32);
    ctx.fillStyle = '#94A3B8';
    ctx.font = '500 11px "Plus Jakarta Sans", system-ui, sans-serif';
    ctx.fillText('Peso: 1,480 kg', 22, -4);
    ctx.fillText('Temp: 18.4 °C', 22, 16);
    ctx.fillText('Ruta: MZT → GDL', 22, 36);
    ctx.fillStyle = '#34D399';
    ctx.fillText('● VERIFICADO MYSQL', 22, 62);

    ctx.restore();
  }

  _drawHubAct(ctx, cx, cy, elapsed, local, darkBg) {
    ctx.save();
    ctx.translate(cx, cy + 12);

    // Isometric terminal slab
    ctx.fillStyle = darkBg ? '#0F172A' : '#CBD5E1';
    ctx.strokeStyle = '#38BDF8';
    ctx.lineWidth = 1.5;
    ctx.beginPath();
    ctx.moveTo(0, -110);
    ctx.lineTo(200, 0);
    ctx.lineTo(0, 110);
    ctx.lineTo(-200, 0);
    ctx.closePath();
    ctx.fill();
    ctx.stroke();

    // Stacked containers (isometric blocks)
    const blocks = [[-90, -15], [-50, -35], [-50, 5], [20, -25], [60, -5]];
    blocks.forEach(([bx, by], i) => {
      ctx.fillStyle = i % 2 === 0 ? '#0284C7' : '#1E293B';
      ctx.strokeStyle = '#38BDF8';
      ctx.lineWidth = 1;
      ctx.fillRect(bx, by, 32, 20);
      ctx.strokeRect(bx, by, 32, 20);
    });

    // Animated gantry crane beam
    const craneOffset = Math.sin(elapsed * 1.4) * 45;
    ctx.strokeStyle = '#38BDF8';
    ctx.lineWidth = 4;
    ctx.beginPath();
    ctx.moveTo(-110, -55);
    ctx.lineTo(110, -55);
    ctx.moveTo(-90, -55);
    ctx.lineTo(-90, 28);
    ctx.moveTo(90, -55);
    ctx.lineTo(90, 28);
    ctx.stroke();

    ctx.fillStyle = '#FFFFFF';
    ctx.fillRect(craneOffset - 12, -62, 24, 14);

    // Corridor arc connections
    ctx.strokeStyle = 'rgba(56, 189, 248, 0.7)';
    ctx.lineWidth = 2;
    ctx.setLineDash([6, 6]);
    ctx.lineDashOffset = -(elapsed * 40);
    ctx.beginPath();
    ctx.moveTo(-165, -20);
    ctx.quadraticCurveTo(0, -135, 165, 18);
    ctx.stroke();
    ctx.setLineDash([]);
    ctx.restore();
  }

  _drawFlagshipAct(ctx, cx, cy, elapsed, local, darkBg) {
    ctx.save();
    this._drawUnitProfile(ctx, cx, cy + 10, 1.15, false, darkBg);

    // Studio rim line
    ctx.strokeStyle = '#38BDF8';
    ctx.lineWidth = 2;
    ctx.beginPath();
    ctx.moveTo(cx - 210, cy + 80);
    ctx.lineTo(cx + 210, cy + 80);
    ctx.stroke();
    ctx.restore();
  }

  _drawUnitProfile(ctx, cx, cy, scale, wireframe, darkBg) {
    ctx.save();
    ctx.translate(cx, cy);
    ctx.scale(scale, scale);

    // Trailer / executive coach hull
    ctx.fillStyle = wireframe ? 'rgba(56, 189, 248, 0.08)' : (darkBg ? '#1E293B' : '#0F172A');
    ctx.strokeStyle = wireframe ? '#38BDF8' : '#38BDF8';
    ctx.lineWidth = wireframe ? 1.8 : 2;
    ctx.beginPath();
    ctx.roundRect(-165, -62, 250, 96, 10);
    ctx.fill();
    ctx.stroke();

    // Aerodynamic front cab
    ctx.fillStyle = wireframe ? 'rgba(56, 189, 248, 0.12)' : '#0284C7';
    ctx.beginPath();
    ctx.moveTo(92, -52);
    ctx.lineTo(148, -46);
    ctx.lineTo(164, -8);
    ctx.lineTo(164, 34);
    ctx.lineTo(92, 34);
    ctx.closePath();
    ctx.fill();
    ctx.stroke();

    // Windshield
    ctx.fillStyle = wireframe ? 'rgba(56, 189, 248, 0.25)' : '#060B14';
    ctx.beginPath();
    ctx.moveTo(118, -42);
    ctx.lineTo(144, -38);
    ctx.lineTo(155, -10);
    ctx.lineTo(118, -10);
    ctx.closePath();
    ctx.fill();

    // Wireframe internal ribs
    if (wireframe) {
      ctx.strokeStyle = 'rgba(56, 189, 248, 0.45)';
      ctx.lineWidth = 1;
      for (let x = -140; x <= 60; x += 28) {
        ctx.beginPath();
        ctx.moveTo(x, -60);
        ctx.lineTo(x, 32);
        ctx.stroke();
      }
    } else {
      ctx.fillStyle = '#38BDF8';
      ctx.fillRect(-150, -14, 215, 5);
    }

    // Wheels
    [-125, -85, 50, 132].forEach((wx) => {
      ctx.fillStyle = wireframe ? 'rgba(6, 11, 20, 0.9)' : '#060B14';
      ctx.strokeStyle = '#38BDF8';
      ctx.lineWidth = 2;
      ctx.beginPath();
      ctx.arc(wx, 38, 17, 0, Math.PI * 2);
      ctx.fill();
      ctx.stroke();
      ctx.beginPath();
      ctx.arc(wx, 38, 7, 0, Math.PI * 2);
      ctx.stroke();
    });

    ctx.restore();
  }

  dispose() {
    // Nothing persistent to release
  }
}
