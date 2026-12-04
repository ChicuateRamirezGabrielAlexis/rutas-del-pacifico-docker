// Lógica frontend ES6+ para Rutas del Pacífico (3D tilt cursor, mapa animado, organigrama, cotizador SMTP y chat)
(function () {
  'use strict';

  const fmtMxn = (val) =>
    '$' + Number(val || 0).toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' MXN';

  const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const hasFinePointer = window.matchMedia('(hover: hover) and (pointer: fine)').matches;

  // 1. Modo claro / oscuro persistente
  const themeToggle = document.getElementById('themeToggle');
  if (themeToggle) {
    themeToggle.setAttribute('aria-pressed', String(document.documentElement.classList.contains('dark')));
    themeToggle.addEventListener('click', () => {
      const isDark = document.documentElement.classList.toggle('dark');
      localStorage.setItem('rp_theme', isDark ? 'dark' : 'light');
      themeToggle.setAttribute('aria-pressed', String(isDark));
    });
  }

  // Menú móvil
  const mobileMenuBtn = document.getElementById('mobileMenuBtn');
  const mobileMenu = document.getElementById('mobileMenu');
  function setMobileMenu(open) {
    if (!mobileMenu || !mobileMenuBtn) return;
    mobileMenu.dataset.open = open ? 'true' : 'false';
    mobileMenuBtn.setAttribute('aria-expanded', String(open));
  }
  if (mobileMenuBtn && mobileMenu) {
    mobileMenuBtn.addEventListener('click', () => setMobileMenu(mobileMenu.dataset.open !== 'true'));
    mobileMenu.querySelectorAll('a').forEach((a) => a.addEventListener('click', () => setMobileMenu(false)));
  }

  // 2. Parallax 3D en Hero + Efecto 3D Tilt + Spotlight en tarjetas (.tilt-card)
  const heroSection = document.getElementById('inicio');
  const heroBgImg = document.getElementById('heroBgImg');
  if (!prefersReduced && hasFinePointer && heroSection && heroBgImg) {
    heroSection.addEventListener('pointermove', (e) => {
      const rect = heroSection.getBoundingClientRect();
      const x = ((e.clientX - rect.left) / rect.width - 0.5) * -14;
      const y = ((e.clientY - rect.top) / rect.height - 0.5) * -10;
      heroBgImg.style.transform = `scale(1.06) translate3d(${x.toFixed(1)}px, ${y.toFixed(1)}px, 0)`;
    });
    heroSection.addEventListener('pointerleave', () => {
      heroBgImg.style.transform = 'scale(1.05) translate3d(0, 0, 0)';
    });
  }

  if (!prefersReduced && hasFinePointer) {
    document.querySelectorAll('.tilt-card').forEach((card) => {
      card.addEventListener('pointermove', (e) => {
        const rect = card.getBoundingClientRect();
        const x = (e.clientX - rect.left) / rect.width;
        const y = (e.clientY - rect.top) / rect.height;
        const rotY = (x - 0.5) * 9;
        const rotX = (0.5 - y) * 9;
        card.style.setProperty('--mx', `${Math.round(x * 100)}%`);
        card.style.setProperty('--my', `${Math.round(y * 100)}%`);
        card.style.transform = `rotateX(${rotX.toFixed(2)}deg) rotateY(${rotY.toFixed(2)}deg) translateY(-2px)`;
      });
      card.addEventListener('pointerleave', () => {
        card.style.transform = 'rotateX(0deg) rotateY(0deg) translateY(0px)';
      });
    });

    document.querySelectorAll('.magnetic-btn').forEach((btn) => {
      btn.addEventListener('pointermove', (e) => {
        const rect = btn.getBoundingClientRect();
        const dx = ((e.clientX - rect.left) / rect.width - 0.5) * 8;
        const dy = ((e.clientY - rect.top) / rect.height - 0.5) * 6;
        btn.style.transform = `translate3d(${dx.toFixed(1)}px, ${dy.toFixed(1)}px, 0)`;
      });
      btn.addEventListener('pointerleave', () => {
        btn.style.transform = 'translate3d(0, 0, 0)';
      });
    });
  }

  // 3. Mapa interactivo animado de operaciones del Corredor Pacífico
  const hubsData = {
    mochis: {
      ciudad: 'Los Mochis, Sinaloa',
      codigo: 'HUB-LMM',
      rutas: 'RP-204 (Culiacán), RP-412 (Guadalajara)',
      flota: 'Irizar i8 (42 plazas) · Freightliner Carga (14.5t)',
      salidas: '07:00, 12:00, 18:30 y 21:00 hrs',
      telemetria: 'GPS Activo · 98.1% puntualidad · Conexión Norte',
      servicio: 'Transporte Ejecutivo',
    },
    culiacan: {
      ciudad: 'Culiacán, Sinaloa',
      codigo: 'HUB-CUL',
      rutas: 'RP-101 (Mazatlán), RP-204 (Los Mochis)',
      flota: 'Irizar i8 (42 plazas) · Sprinter Express',
      salidas: 'Cada 2 horas de 06:30 a 19:00 hrs',
      telemetria: 'Centro Operativo Tres Ríos · Monitoreo 24/7',
      servicio: 'Transporte Ejecutivo',
    },
    mazatlan: {
      ciudad: 'Mazatlán, Sinaloa (Matriz)',
      codigo: 'HUB-MZT',
      rutas: 'RP-101 (Culiacán), RP-105 (GDL), RP-308 (Tepic)',
      flota: 'Irizar i8 · Volvo 9800 DD · Marcopolo Charter (46p)',
      salidas: '05:00 a 23:30 hrs · Despacho continuo',
      telemetria: 'Torre Central GPS · +45 unidades monitoreadas',
      servicio: 'Primera Clase',
    },
    tepic: {
      ciudad: 'Tepic, Nayarit',
      codigo: 'HUB-TPQ',
      rutas: 'RP-308 (Mazatlán), conexión Occidente',
      flota: 'Marcopolo Paradiso (46 plazas) · Paquetería Ocurre',
      salidas: '09:00, 15:00 y 20:00 hrs',
      telemetria: 'Punto de enlace Sierra-Costa · GPS Activo',
      servicio: 'Paquetería y Logística',
    },
    guadalajara: {
      ciudad: 'Guadalajara, Jalisco',
      codigo: 'HUB-GDL',
      rutas: 'RP-105 (Mazatlán), RP-412 (Los Mochis)',
      flota: 'Volvo 9800 DD (36 plazas) · Carga Consolidada',
      salidas: '08:00, 18:30, 21:30 y 23:00 hrs',
      telemetria: 'Módulo Zapopan · Distribución Occidente',
      servicio: 'Primera Clase',
    },
  };

  const hubBtns = document.querySelectorAll('.corridor-hub-btn');
  function selectHub(key) {
    const info = hubsData[key];
    if (!info) return;
    document.getElementById('hubCode').textContent = info.codigo;
    document.getElementById('hubCity').textContent = info.ciudad;
    document.getElementById('hubRoutes').textContent = info.rutas;
    document.getElementById('hubFleet').textContent = info.flota;
    document.getElementById('hubSchedule').textContent = info.salidas;
    document.getElementById('hubTelemetry').textContent = info.telemetria;
    const cta = document.getElementById('hubQuoteBtn');
    if (cta) cta.dataset.selectServicio = info.servicio;

    document.querySelectorAll('button.corridor-hub-btn').forEach((b) => {
      const active = b.dataset.hub === key;
      b.setAttribute('aria-pressed', String(active));
      b.classList.toggle('bg-rose-600', active);
      b.classList.toggle('text-white', active);
      b.classList.toggle('border-rose-600', active);
      b.classList.toggle('bg-slate-900', !active);
      b.classList.toggle('text-slate-200', !active);
      b.classList.toggle('border-slate-700', !active);
    });
  }
  hubBtns.forEach((btn) => btn.addEventListener('click', () => selectHub(btn.dataset.hub)));
  if (hubBtns.length) selectHub('mazatlan');

  // 4. Organigrama interactivo (filtro + detalle)
  const orgBtns = document.querySelectorAll('.org-filter-btn');
  const orgCards = document.querySelectorAll('.org-card');
  const orgDetalle = document.getElementById('orgDetalle');

  orgBtns.forEach((btn) => {
    btn.addEventListener('click', () => {
      const dep = btn.dataset.dep;
      orgBtns.forEach((b) => {
        b.setAttribute('aria-pressed', 'false');
        b.classList.remove('bg-rose-600', 'text-white', 'border-rose-600');
        b.classList.add('bg-slate-100', 'dark:bg-slate-800', 'text-slate-700', 'dark:text-slate-200', 'border-slate-200', 'dark:border-slate-700');
      });
      btn.setAttribute('aria-pressed', 'true');
      btn.classList.remove('bg-slate-100', 'dark:bg-slate-800', 'text-slate-700', 'dark:text-slate-200', 'border-slate-200', 'dark:border-slate-700');
      btn.classList.add('bg-rose-600', 'text-white', 'border-rose-600');

      orgCards.forEach((card) => {
        const match = dep === 'ALL' || card.dataset.dep === dep;
        card.classList.toggle('hidden', !match);
      });
    });
  });

  orgCards.forEach((card) => {
    card.addEventListener('click', () => {
      if (!orgDetalle) return;
      document.getElementById('orgDetDep').textContent = card.dataset.dep || '';
      document.getElementById('orgDetNombre').textContent = card.dataset.nombre || '';
      document.getElementById('orgDetPuesto').textContent = card.dataset.puesto || '';
      const mail = document.getElementById('orgDetMail');
      mail.href = 'mailto:' + (card.dataset.correo || '');
      mail.textContent = card.dataset.correo || 'Contactar';
      orgDetalle.classList.remove('hidden');
    });
  });

  // 5. Filtro de rutas (respuesta instantánea 0ms)
  const filtroRuta = document.getElementById('filtroRuta');
  if (filtroRuta) {
    filtroRuta.addEventListener('input', () => {
      const q = filtroRuta.value.toLowerCase();
      document.querySelectorAll('.fila-ruta').forEach((tr) => {
        tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none';
      });
    });
  }

  // 6. Cotizador en tiempo real + envío SMTP/MySQL
  const cotServicio = document.getElementById('cotServicio');
  const cotRuta = document.getElementById('cotRuta');
  const cotCantidad = document.getElementById('cotCantidad');

  const tarifasBase = {
    'Transporte Ejecutivo': 520,
    'Primera Clase': 780,
    'Paquetería y Logística': 280,
    'Renta de Unidades': 9800,
  };

  function updateQuotePreview() {
    if (!cotServicio || !cotRuta || !cotCantidad) return;
    const serv = cotServicio.value;
    const qty = Math.max(1, parseInt(cotCantidad.value, 10) || 1);
    const opt = cotRuta.options[cotRuta.selectedIndex];
    const rutaTarifa = parseFloat(opt?.dataset?.tarifa || '520');

    let unit = tarifasBase[serv] || 520;
    if (serv === 'Transporte Ejecutivo' && cotRuta.value !== '0') {
      unit = rutaTarifa;
    } else if (serv === 'Primera Clase' && cotRuta.value !== '0') {
      unit = Math.round(rutaTarifa * 1.15 * 100) / 100;
    }

    const subtotal = unit * qty;
    const descuento = qty >= 5 ? subtotal * 0.08 : 0;
    const base = subtotal - descuento;
    const iva = base * 0.16;
    const total = base + iva;

    document.getElementById('prevServicio').textContent = serv;
    document.getElementById('prevSubtotal').textContent = fmtMxn(subtotal);
    document.getElementById('prevDescuento').textContent = '-' + fmtMxn(descuento);
    document.getElementById('prevIva').textContent = fmtMxn(iva);
    document.getElementById('prevTotal').textContent = fmtMxn(total);
  }

  if (cotServicio && cotRuta && cotCantidad) {
    [cotServicio, cotRuta, cotCantidad].forEach((el) => el.addEventListener('input', updateQuotePreview));
    [cotServicio, cotRuta].forEach((el) => el.addEventListener('change', updateQuotePreview));
    updateQuotePreview();
  }

  document.querySelectorAll('.btn-elegir-servicio').forEach((btn) => {
    btn.addEventListener('click', () => {
      if (cotServicio && btn.dataset.selectServicio) {
        cotServicio.value = btn.dataset.selectServicio;
        updateQuotePreview();
      }
      document.getElementById('cotizador')?.scrollIntoView({ behavior: 'smooth' });
    });
  });

  const formCotizador = document.getElementById('formCotizador');
  if (formCotizador) {
    formCotizador.addEventListener('submit', async (e) => {
      e.preventDefault();
      const btn = document.getElementById('btnCotizar');
      const box = document.getElementById('msgCotizador');
      btn.disabled = true;
      btn.textContent = 'Procesando cotización y envío...';

      try {
        const data = Object.fromEntries(new FormData(formCotizador));
        data.action = 'cotizar';
        const res = await fetch('api.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(data),
        });
        const json = await res.json();
        box.classList.remove(
          'hidden',
          'bg-emerald-50', 'dark:bg-emerald-950', 'border-emerald-300', 'text-emerald-800', 'dark:text-emerald-200',
          'bg-red-50', 'dark:bg-red-950', 'border-red-300', 'text-red-800', 'dark:text-red-200'
        );

        if (json.ok) {
          box.classList.add('bg-emerald-50', 'dark:bg-emerald-950', 'border-emerald-300', 'text-emerald-800', 'dark:text-emerald-200');
          box.textContent =
            `Folio ${json.folio} registrado (${json.servicio} - ${json.ruta}). ` +
            `Total: ${fmtMxn(json.resumen.total_mxn)} [motor: ${json.resumen.engine}]. ` +
            `${json.correo_detalle}`;
          formCotizador.reset();
          updateQuotePreview();
        } else {
          box.classList.add('bg-red-50', 'dark:bg-red-950', 'border-red-300', 'text-red-800', 'dark:text-red-200');
          box.textContent = json.error || 'No se pudo procesar la cotización.';
        }
      } catch (_) {
        box.classList.remove('hidden');
        box.classList.add('bg-red-50', 'border-red-300', 'text-red-800');
        box.textContent = 'Error de comunicación con el servidor.';
      } finally {
        btn.disabled = false;
        btn.textContent = 'Generar Cotización y Enviar por Correo';
      }
    });
  }

  // 7. Mapas de sucursales + Formulario de contacto
  const mapaFrame = document.getElementById('mapaSucursal');
  const mapBtns = document.querySelectorAll('.btn-mapa');
  mapBtns.forEach((btn) => {
    btn.addEventListener('click', () => {
      if (mapaFrame && btn.dataset.mapUrl) mapaFrame.src = btn.dataset.mapUrl;
      mapBtns.forEach((b) => {
        b.classList.remove('bg-rose-600', 'text-white');
        b.classList.add('bg-slate-900', 'text-slate-300', 'border', 'border-slate-700');
      });
      btn.classList.remove('bg-slate-900', 'text-slate-300', 'border', 'border-slate-700');
      btn.classList.add('bg-rose-600', 'text-white');
    });
  });

  const formContacto = document.getElementById('formContacto');
  if (formContacto) {
    formContacto.addEventListener('submit', async (e) => {
      e.preventDefault();
      const box = document.getElementById('msgContacto');
      const data = Object.fromEntries(new FormData(formContacto));
      data.action = 'contacto';
      const res = await fetch('api.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data),
      });
      const json = await res.json();
      box.classList.remove('hidden', 'bg-emerald-900', 'text-emerald-200', 'bg-red-900', 'text-red-200');
      if (json.ok) {
        box.classList.add('bg-emerald-900', 'text-emerald-200');
        box.textContent = json.mensaje;
        formContacto.reset();
      } else {
        box.classList.add('bg-red-900', 'text-red-200');
        box.textContent = json.error || 'Error al guardar mensaje.';
      }
    });
  }

  // 8. Widget flotante de chat en vivo
  const chatToggleBtn = document.getElementById('chatToggleBtn');
  const chatCloseBtn = document.getElementById('chatCloseBtn');
  const chatPanel = document.getElementById('chatPanel');
  const chatMessages = document.getElementById('chatMessages');
  const formChatWidget = document.getElementById('formChatWidget');
  const chatInput = document.getElementById('chatInput');
  const chatUserName = document.getElementById('chatUserName');

  let sesionId = localStorage.getItem('rp_chat_session');
  if (!sesionId) {
    sesionId = 'rp-' + Math.random().toString(36).slice(2) + Date.now().toString(36);
    localStorage.setItem('rp_chat_session', sesionId);
  }
  let chatLoaded = false;

  function setChatOpen(open) {
    if (!chatPanel || !chatToggleBtn) return;
    chatPanel.dataset.open = open ? 'true' : 'false';
    chatToggleBtn.setAttribute('aria-expanded', String(open));
    if (open) {
      loadChatHistory();
      chatInput?.focus();
    }
  }

  function appendChatBubble(sender, author, text) {
    if (!chatMessages) return;
    const div = document.createElement('div');
    const isClient = sender === 'cliente';
    div.className = isClient
      ? 'chat-bubble-enter ml-6 p-3 rounded-lg bg-rose-600 text-white'
      : 'chat-bubble-enter mr-6 p-3 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-slate-700 dark:text-slate-200';
    const strong = document.createElement('strong');
    strong.className = isClient ? 'block text-rose-100 mb-0.5' : 'block text-rose-600 dark:text-sky-400 mb-0.5';
    strong.textContent = author;
    const p = document.createElement('p');
    p.textContent = text;
    div.appendChild(strong);
    div.appendChild(p);
    chatMessages.appendChild(div);
    chatMessages.scrollTop = chatMessages.scrollHeight;
  }

  async function loadChatHistory() {
    if (chatLoaded) return;
    chatLoaded = true;
    try {
      const res = await fetch(`api.php?action=chat_historial&sesion_id=${encodeURIComponent(sesionId)}`);
      const json = await res.json();
      if (json.ok && Array.isArray(json.mensajes)) {
        json.mensajes.forEach((m) => appendChatBubble(m.remitente, m.nombre_usuario, m.mensaje));
      }
    } catch (_) {
    }
  }

  if (chatToggleBtn && chatPanel) {
    chatToggleBtn.addEventListener('click', () => setChatOpen(chatPanel.dataset.open !== 'true'));
  }
  if (chatCloseBtn) {
    chatCloseBtn.addEventListener('click', () => setChatOpen(false));
  }
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && chatPanel?.dataset.open === 'true') {
      setChatOpen(false);
      chatToggleBtn?.focus();
    }
  });

  async function sendChatMessage(text) {
    const clean = text.trim();
    if (!clean) return;
    const user = (chatUserName?.value || '').trim() || 'Visitante';
    appendChatBubble('cliente', user, clean);
    if (chatInput) chatInput.value = '';

    try {
      const res = await fetch('api.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          action: 'chat_enviar',
          sesion_id: sesionId,
          nombre_usuario: user,
          mensaje: clean,
        }),
      });
      const json = await res.json();
      if (json.ok) {
        appendChatBubble('bot', 'Asistente Rutas del Pacífico', json.respuesta);
      } else {
        appendChatBubble('bot', 'Sistema', json.error || 'No se pudo enviar el mensaje.');
      }
    } catch (_) {
      appendChatBubble('bot', 'Sistema', 'Error de conexión con el servidor de chat.');
    }
  }

  if (formChatWidget) {
    formChatWidget.addEventListener('submit', (e) => {
      e.preventDefault();
      sendChatMessage(chatInput?.value || '');
    });
  }

  document.querySelectorAll('.chat-quick').forEach((btn) => {
    btn.addEventListener('click', () => sendChatMessage(btn.dataset.q || ''));
  });
})();
