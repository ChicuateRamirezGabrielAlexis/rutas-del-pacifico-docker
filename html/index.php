<?php
declare(strict_types=1);
require_once __DIR__ . '/config/db.php';

function e(string $v): string
{
    return htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$rutas      = [];
$terminales = [];
$sucursales = [];
$miembros   = [];
$flota      = [];
$dbError    = '';

$flotaDefault = [
    [
        'codigo_unidad'       => 'UNI-801',
        'modelo'              => 'Irizar i8 Integral Ejecutivo',
        'tipo_servicio'       => 'Transporte Ejecutivo',
        'capacidad_pasajeros' => 42,
        'capacidad_carga_kg'  => 1800,
        'motor'               => 'Scania Euro VI 450 HP',
        'amenidades'          => 'Wi-Fi satelital, USB-C, asientos ergonómicos 135°, climatización dual, sanitario y GPS 24/7',
        'imagen_url'          => 'https://images.unsplash.com/photo-1544620347-c4fd4a3d5957?auto=format&fit=crop&w=1200&q=85',
        'gps_estado'          => 'En ruta',
        'ruta_actual'         => 'RP-101 · Mazatlán → Culiacán',
    ],
    [
        'codigo_unidad'       => 'UNI-902',
        'modelo'              => 'Volvo 9800 DD Primera Clase',
        'tipo_servicio'       => 'Primera Clase',
        'capacidad_pasajeros' => 36,
        'capacidad_carga_kg'  => 2200,
        'motor'               => 'Volvo D13K 500 HP',
        'amenidades'          => 'Cabina silenciosa 2+1, pantallas HD individuales, reposapiernas, cafetería y telemetría',
        'imagen_url'          => 'https://images.unsplash.com/photo-1570125909232-eb263c188f7e?auto=format&fit=crop&w=1200&q=85',
        'gps_estado'          => 'En ruta',
        'ruta_actual'         => 'RP-105 · Mazatlán → Guadalajara',
    ],
    [
        'codigo_unidad'       => 'CAR-405',
        'modelo'              => 'Freightliner Cascadia & Sprinter Logística',
        'tipo_servicio'       => 'Paquetería y Logística',
        'capacidad_pasajeros' => 2,
        'capacidad_carga_kg'  => 14500,
        'motor'               => 'Detroit DD15 475 HP',
        'amenidades'          => 'Caja seca sellada, sensores térmicos, escaneo QR de guías y rastreo satelital continuo',
        'imagen_url'          => 'https://images.unsplash.com/photo-1601584115197-04ecc0da31d7?auto=format&fit=crop&w=1200&q=85',
        'gps_estado'          => 'En ruta',
        'ruta_actual'         => 'Corredor Los Mochis → Guadalajara',
    ],
    [
        'codigo_unidad'       => 'TUR-710',
        'modelo'              => 'Marcopolo Paradiso 1350 Charter',
        'tipo_servicio'       => 'Renta de Unidades',
        'capacidad_pasajeros' => 46,
        'capacidad_carga_kg'  => 2600,
        'motor'               => 'Mercedes-Benz OM 460 LA',
        'amenidades'          => 'Micrófono guía, doble pantalla panorámica, bodegas amplias, seguro de viajero y operador certificado',
        'imagen_url'          => 'https://images.unsplash.com/photo-1557223562-6c77ef16210f?auto=format&fit=crop&w=1200&q=85',
        'gps_estado'          => 'Disponible',
        'ruta_actual'         => 'Base Mazatlán · Servicio Privado',
    ],
];

try {
    $pdo        = getDb();
    $rutas      = $pdo->query('SELECT * FROM rutas WHERE activa = 1 ORDER BY id ASC')->fetchAll();
    $terminales = $pdo->query('SELECT * FROM terminales ORDER BY id ASC')->fetchAll();
    $sucursales = $pdo->query('SELECT * FROM sucursales ORDER BY id ASC')->fetchAll();
    $miembros   = $pdo->query('SELECT * FROM miembros WHERE activo = 1 ORDER BY id ASC')->fetchAll();
    try {
        $flota = $pdo->query('SELECT * FROM flota WHERE activo = 1 ORDER BY id ASC')->fetchAll();
    } catch (Throwable $ignore) {
        $flota = [];
    }
} catch (Throwable $ex) {
    $dbError = $ex->getMessage();
}

if (empty($flota)) {
    $flota = $flotaDefault;
}

$director = null;
$equipoOperativo = [];
foreach ($miembros as $m) {
    if ($director === null && stripos((string)$m['puesto'], 'Director') !== false) {
        $director = $m;
    } else {
        $equipoOperativo[] = $m;
    }
}
$departamentos = array_values(array_unique(array_map(fn($m) => (string)$m['departamento'], $miembros)));
?>
<!DOCTYPE html>
<html lang="es" class="scroll-smooth">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="description" content="Rutas del Pacífico: transporte ejecutivo, primera clase, paquetería empresarial y renta privada de unidades entre Mazatlán, Culiacán, Los Mochis, Tepic y Guadalajara con monitoreo satelital 24/7." />
  <title>Rutas del Pacífico | Transporte Ejecutivo y Logística</title>
  <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 40 40'%3E%3Crect width='40' height='40' rx='10' fill='%23060b14'/%3E%3Cpath d='M9 28C14 19 21 17 26 20C29 22 31 19 32 13' stroke='%2338bdf8' stroke-width='3' stroke-linecap='round' fill='none'/%3E%3Ccircle cx='9' cy='28' r='2.8' fill='%23ffffff'/%3E%3Ccircle cx='32' cy='13' r='2.8' fill='%2338bdf8'/%3E%3C/svg%3E" />
  <script>
    (function () {
      var saved = localStorage.getItem('rp_theme');
      if (saved === 'dark' || (!saved && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
        document.documentElement.classList.add('dark');
      }
    })();
  </script>
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    if (window.tailwind) {
      tailwind.config = {
        darkMode: 'class',
        theme: {
          extend: {
            fontFamily: {
              sans: ['Plus Jakarta Sans', 'system-ui', 'sans-serif'],
              display: ['Plus Jakarta Sans', 'system-ui', 'sans-serif'],
            }
          }
        }
      };
    }
  </script>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="assets/motion.css" />
</head>
<body class="bg-slate-100 text-slate-900 dark:bg-slate-950 dark:text-slate-100 antialiased">

  <a href="#main-content" class="skip-link">Saltar al contenido principal</a>

  <!-- NAVEGACIÓN PRINCIPAL -->
  <header class="sticky top-0 z-40 bg-[#060B14]/95 backdrop-blur border-b border-slate-800/80 text-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-3 flex items-center justify-between gap-3">
      <a href="#inicio" class="flex items-center gap-3 min-w-0" aria-label="Rutas del Pacífico - Inicio">
        <svg class="w-9 h-9 shrink-0" viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
          <rect width="40" height="40" rx="10" fill="#0F172A" stroke="#38BDF8" stroke-opacity="0.4" stroke-width="1.5"/>
          <path d="M9 28C14 19 21 17 26 20C29 22 31 19 32 13" stroke="#38BDF8" stroke-width="2.6" stroke-linecap="round"/>
          <circle cx="9" cy="28" r="2.6" fill="#F8FAFC"/>
          <circle cx="32" cy="13" r="2.6" fill="#38BDF8"/>
        </svg>
        <div class="min-w-0">
          <span class="font-display block text-base sm:text-lg font-bold tracking-tight text-white leading-none whitespace-nowrap">
            Rutas del <span class="text-sky-400">Pacífico</span>
          </span>
          <span class="hidden sm:block text-[10px] font-medium uppercase tracking-[0.14em] text-slate-400 mt-1 truncate">
            Movilidad Ejecutiva • Logística 24/7
          </span>
        </div>
      </a>

      <nav aria-label="Navegación principal" class="hidden xl:flex items-center gap-5 text-[13px] font-medium text-slate-300">
        <a href="#inicio" class="whitespace-nowrap hover:text-sky-400">Inicio</a>
        <a href="#acerca" class="whitespace-nowrap hover:text-sky-400">Acerca de</a>
        <a href="#organigrama" class="whitespace-nowrap hover:text-sky-400">Organigrama</a>
        <a href="#identidad" class="whitespace-nowrap hover:text-sky-400">Misión y Valores</a>
        <a href="#servicios" class="whitespace-nowrap hover:text-sky-400">Flota y Servicios</a>
        <a href="#cotizador" class="whitespace-nowrap hover:text-sky-400">Cotizador</a>
        <a href="#contacto" class="whitespace-nowrap hover:text-sky-400">Contacto</a>
      </nav>

      <div class="flex items-center gap-2 shrink-0">
        <button id="themeToggle" type="button" aria-label="Cambiar modo claro u oscuro" aria-pressed="false"
                class="btn-tactile p-2 rounded-lg border border-slate-700 bg-slate-900 text-slate-200 hover:border-sky-500">
          <svg class="w-5 h-5 hidden dark:block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41"/>
          </svg>
          <svg class="w-5 h-5 block dark:hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>
          </svg>
        </button>

        <a href="#cotizador" class="magnetic-btn btn-tactile hidden sm:inline-flex items-center whitespace-nowrap px-4 py-2 rounded-lg bg-sky-500 hover:bg-sky-400 text-slate-950 text-sm font-semibold">
          Cotizar Ahora
        </a>

        <button id="mobileMenuBtn" type="button" aria-label="Abrir menú de navegación" aria-expanded="false" aria-controls="mobileMenu"
                class="btn-tactile xl:hidden p-2 rounded-lg border border-slate-700 text-slate-200">
          <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path d="M4 6h16M4 12h16M4 18h16"/>
          </svg>
        </button>
      </div>
    </div>

    <nav id="mobileMenu" aria-label="Navegación móvil" data-open="false"
         class="mobile-drawer xl:hidden border-t border-slate-800 bg-[#060B14] px-4 py-3">
      <div class="grid grid-cols-2 gap-2 text-sm font-medium text-slate-200">
        <a href="#inicio" class="py-2 px-2 rounded hover:bg-slate-800">Inicio</a>
        <a href="#acerca" class="py-2 px-2 rounded hover:bg-slate-800">Acerca de</a>
        <a href="#organigrama" class="py-2 px-2 rounded hover:bg-slate-800">Organigrama</a>
        <a href="#identidad" class="py-2 px-2 rounded hover:bg-slate-800">Misión y Valores</a>
        <a href="#servicios" class="py-2 px-2 rounded hover:bg-slate-800">Flota y Servicios</a>
        <a href="#cotizador" class="py-2 px-2 rounded hover:bg-slate-800">Cotizador</a>
        <a href="#contacto" class="py-2 px-2 rounded hover:bg-slate-800">Contacto</a>
      </div>
    </nav>
  </header>

  <?php if ($dbError !== ''): ?>
    <div role="alert" class="bg-rose-700 text-white text-sm px-4 py-2.5 text-center font-medium">
      Aviso de conexión MySQL: <?= e($dbError) ?>
    </div>
  <?php endif; ?>

  <main id="main-content">
    <!-- 1. INICIO: EXPERIENCIA SCROLLYTELLING FOTORREALISTA EN 5 ESCENAS (400vh STICKY) -->
    <section id="inicio" class="relative h-[400vh] bg-[#060B14] text-white border-b border-slate-800"
             data-active-act="0" data-render-engine="boot" data-theme="dark" aria-label="Experiencia cinematográfica Rutas del Pacífico">
      <div id="scrollyViewport" class="sticky top-[60px] h-[calc(100dvh-60px)] w-full overflow-hidden">
        <!-- Lienzo Canvas 2D HD fotorrealista (100% local en assets/renders/ y assets/frames/) -->
        <div id="scrollyCanvasHost" class="absolute inset-0 z-0"></div>
        <!-- Velo lateral sutil para contraste editorial del HUD sin tapar el sujeto principal -->
        <div class="scrolly-scrim absolute inset-0 z-[1] pointer-events-none" aria-hidden="true"></div>

        <!-- HUD Superior Minimalista (telemetría + contador de escena + progreso) -->
        <div class="scrolly-top-hud relative z-10 pointer-events-none max-w-7xl mx-auto px-4 sm:px-6 pt-3 sm:pt-6 flex items-center justify-between gap-3 text-[11px] font-semibold tracking-wider uppercase">
          <div class="scrolly-pill-bar inline-flex items-center gap-2 px-3 py-1.5 rounded-full backdrop-blur max-w-full truncate">
            <span class="w-2 h-2 rounded-full bg-sky-400 shrink-0"></span>
            <span id="scrollyTelemetryTag" class="scrolly-eyebrow num-tabular truncate">GPS 24/7 • CORREDOR PACÍFICO • 98.4% PUNTUALIDAD</span>
          </div>
          <div class="scrolly-pill-bar hidden sm:flex items-center gap-3 px-3.5 py-1.5 rounded-full backdrop-blur num-tabular shrink-0">
            <span id="scrollyActCounter">ESCENA 01 / 05</span>
            <span class="scrolly-progress-track w-20 h-1 rounded-full overflow-hidden">
              <span id="scrollyProgressBar" class="block h-full bg-sky-400 origin-left" style="transform: scaleX(0.06);"></span>
            </span>
            <span id="scrollyEngineBadge" class="scrolly-eyebrow text-[10px]">HD</span>
          </div>
        </div>

        <!-- Capas Narrativas de las 5 Escenas -->
        <div class="scrolly-card-layer absolute inset-0 z-10 pointer-events-none flex items-start sm:items-center pt-14 sm:pt-0">
          <div class="scrolly-card-wrap max-w-7xl mx-auto w-full px-4 sm:px-6">
            <div class="scrolly-card-stack relative min-h-[240px] sm:min-h-[300px]">

              <!-- ESCENA 01 (0%-20%): Panorámica en carretera costera del Pacífico -->
              <div class="scrolly-act scrolly-card max-w-[520px] p-4 sm:p-7 rounded-2xl backdrop-blur"
                   data-act="0" data-active="true" aria-hidden="false">
                <span class="scrolly-eyebrow inline-block text-[11px] font-bold uppercase tracking-widest mb-1.5 sm:mb-2">01 • Corredor del Pacífico</span>
                <h1 class="scrolly-title font-display text-xl sm:text-4xl lg:text-[42px] font-extrabold leading-[1.08] tracking-tight mb-2.5 sm:mb-3">
                  Transporte ejecutivo y logística de precisión
                </h1>
                <p class="scrolly-copy text-xs sm:text-base leading-relaxed mb-4 sm:mb-5">
                  Operamos transporte ejecutivo, primera clase, paquetería empresarial y renta privada de unidades entre Mazatlán, Culiacán, Los Mochis, Tepic y Guadalajara con monitoreo satelital 24/7.
                </p>
                <div class="flex flex-wrap gap-2.5">
                  <a href="#cotizador" class="magnetic-btn btn-tactile px-4 sm:px-5 py-2 sm:py-2.5 rounded-lg bg-sky-500 hover:bg-sky-400 text-slate-950 text-xs sm:text-sm font-bold">
                    Cotizar con Envío a Correo
                  </a>
                  <a href="#red-en-vivo" class="scrolly-btn-secondary magnetic-btn btn-tactile px-4 sm:px-5 py-2 sm:py-2.5 rounded-lg text-xs sm:text-sm font-semibold">
                    Ver Mapa de Operaciones
                  </a>
                </div>
              </div>

              <!-- ESCENA 02 (20%-40%): Vista técnica trasera/lateral con escaneo digital y telemetría -->
              <div class="scrolly-act scrolly-card max-w-[490px] p-4 sm:p-7 rounded-2xl backdrop-blur"
                   data-act="1" data-active="false" aria-hidden="true">
                <span class="scrolly-eyebrow inline-block text-[11px] font-bold uppercase tracking-widest mb-1.5 sm:mb-2">02 • Escaneo Digital y Telemetría GPS</span>
                <h2 class="scrolly-title font-display text-xl sm:text-3xl font-extrabold leading-tight mb-2.5 sm:mb-3">
                  VISIBILIDAD TOTAL DE RUTA Y CARGA
                </h2>
                <p class="scrolly-copy text-xs sm:text-sm leading-relaxed mb-4">
                  Sensores internos de temperatura, compartimento de carga sellado y enlace GPS satelital reportan el estado de cada unidad en tiempo real a nuestro centro de control en Mazatlán.
                </p>
                <div class="grid grid-cols-3 gap-2 text-[11px] num-tabular">
                  <div class="scrolly-metric p-2.5 rounded-lg">
                    <span class="scrolly-metric-label block">Enlace</span>
                    <strong class="scrolly-metric-accent">GPS 24/7</strong>
                  </div>
                  <div class="scrolly-metric p-2.5 rounded-lg">
                    <span class="scrolly-metric-label block">Sensores</span>
                    <strong class="scrolly-metric-value">Térmicos</strong>
                  </div>
                  <div class="scrolly-metric p-2.5 rounded-lg">
                    <span class="scrolly-metric-label block">Flota</span>
                    <strong class="scrolly-metric-ok">Euro VI</strong>
                  </div>
                </div>
              </div>

              <!-- ESCENA 03 (40%-60%): Macro interior logístico hacia etiqueta QR y sensor térmico -->
              <div class="scrolly-act scrolly-card max-w-[470px] p-4 sm:p-7 rounded-2xl backdrop-blur"
                   data-act="2" data-active="false" aria-hidden="true">
                <span class="scrolly-eyebrow inline-block text-[11px] font-bold uppercase tracking-widest mb-1.5 sm:mb-2">03 • Trazabilidad Digital QR</span>
                <h2 class="scrolly-title font-display text-xl sm:text-3xl font-extrabold leading-tight mb-2.5 sm:mb-3">
                  Folio RP-2026-8419 verificado en MySQL
                </h2>
                <p class="scrolly-copy text-xs sm:text-sm leading-relaxed mb-4">
                  Cada guía y boleto cuenta con código QR digital auditable desde la recolección hasta la entrega final con peso, temperatura y destino sincronizados.
                </p>
                <div class="grid grid-cols-2 gap-2 text-xs num-tabular">
                  <div class="scrolly-metric p-2.5 rounded-lg">
                    <span class="scrolly-metric-label block text-[10px]">PESO CARGA</span>
                    <strong class="scrolly-metric-value">1,480 kg</strong>
                  </div>
                  <div class="scrolly-metric p-2.5 rounded-lg">
                    <span class="scrolly-metric-label block text-[10px]">TEMPERATURA</span>
                    <strong class="scrolly-metric-accent">18.4 °C</strong>
                  </div>
                  <div class="scrolly-metric col-span-2 p-2.5 rounded-lg flex justify-between">
                    <span class="scrolly-metric-label">DESTINO</span>
                    <strong class="scrolly-metric-ok">Mazatlán → Guadalajara</strong>
                  </div>
                </div>
              </div>

              <!-- ESCENA 04 (60%-80%): Vista aérea isométrica de centro de distribución y terminal -->
              <div class="scrolly-act scrolly-card max-w-[510px] p-4 sm:p-7 rounded-2xl backdrop-blur"
                   data-act="3" data-active="false" aria-hidden="true">
                <span class="scrolly-eyebrow inline-block text-[11px] font-bold uppercase tracking-widest mb-1.5 sm:mb-2">04 • Red Intermodal del Pacífico</span>
                <h2 class="scrolly-title font-display text-xl sm:text-3xl font-extrabold leading-tight mb-2.5 sm:mb-3">
                  HUB LOGÍSTICO Y DESPACHO AUTOMATIZADO
                </h2>
                <p class="scrolly-copy text-xs sm:text-sm leading-relaxed mb-4">
                  Terminales propias, patio de maniobras, andenes y grúa pórtico sincronizados entre Mazatlán, Culiacán, Los Mochis, Tepic y Guadalajara para salidas sin demoras.
                </p>
                <div class="flex flex-wrap gap-2 text-[11px] font-semibold">
                  <span class="scrolly-chip px-2.5 py-1 rounded">Los Mochis</span>
                  <span class="scrolly-chip px-2.5 py-1 rounded">Culiacán</span>
                  <span class="px-2.5 py-1 rounded bg-sky-500 text-slate-950 font-bold">Mazatlán Hub</span>
                  <span class="scrolly-chip px-2.5 py-1 rounded">Tepic</span>
                  <span class="scrolly-chip px-2.5 py-1 rounded">Guadalajara</span>
                </div>
              </div>

              <!-- ESCENA 05 (80%-100%): Toma heroica frontal de flota ejecutiva insignia -->
              <div class="scrolly-act scrolly-card max-w-[520px] p-4 sm:p-7 rounded-2xl backdrop-blur"
                   data-act="4" data-active="false" aria-hidden="true">
                <span class="scrolly-eyebrow inline-block text-[11px] font-bold uppercase tracking-widest mb-1.5 sm:mb-2">05 • Flota Insignia</span>
                <h2 class="scrolly-title font-display text-xl sm:text-4xl font-extrabold leading-tight mb-2.5 sm:mb-3">
                  Tu carga y tu ruta, bajo control total.
                </h2>
                <p class="scrolly-copy text-xs sm:text-sm leading-relaxed mb-4 sm:mb-5">
                  Explora nuestras unidades reales con especificaciones de capacidad, consulta rutas activas o genera tu cotización oficial con envío directo a tu correo.
                </p>
                <div class="flex flex-wrap gap-2.5">
                  <a href="#cotizador" class="magnetic-btn btn-tactile px-4 sm:px-5 py-2 sm:py-2.5 rounded-lg bg-sky-500 hover:bg-sky-400 text-slate-950 text-xs sm:text-sm font-bold">
                    Ir al Cotizador
                  </a>
                  <a href="#servicios" class="scrolly-btn-secondary magnetic-btn btn-tactile px-4 sm:px-5 py-2 sm:py-2.5 rounded-lg text-xs sm:text-sm font-semibold">
                    Ver Flota y Capacidades
                  </a>
                </div>
              </div>

            </div>
          </div>
        </div>

        <!-- Dock Inferior de Escenas 01 a 05 (alineado a la izquierda para no chocar con el botón Chat en móvil) -->
        <div class="scrolly-dock-layer absolute bottom-5 inset-x-0 z-20 pointer-events-none px-4 sm:px-6">
          <div class="max-w-7xl mx-auto flex items-center justify-between gap-3">
            <nav aria-label="Selector de escenas"
                 class="scrolly-pill-bar pointer-events-auto inline-flex items-center gap-1 p-1 rounded-full backdrop-blur shadow-xl">
              <button type="button" data-chapter-btn="0" data-active="true" aria-pressed="true" class="chapter-pill btn-tactile">01 <span class="hidden md:inline">Corredor</span></button>
              <button type="button" data-chapter-btn="1" data-active="false" aria-pressed="false" class="chapter-pill btn-tactile">02 <span class="hidden md:inline">Telemetría</span></button>
              <button type="button" data-chapter-btn="2" data-active="false" aria-pressed="false" class="chapter-pill btn-tactile">03 <span class="hidden md:inline">QR</span></button>
              <button type="button" data-chapter-btn="3" data-active="false" aria-pressed="false" class="chapter-pill btn-tactile">04 <span class="hidden md:inline">Hub</span></button>
              <button type="button" data-chapter-btn="4" data-active="false" aria-pressed="false" class="chapter-pill btn-tactile">05 <span class="hidden md:inline">Flota</span></button>
            </nav>
            <span class="scrolly-pill-bar hidden lg:inline-flex items-center gap-2 mr-44 px-3 py-1.5 rounded-full text-[11px] font-semibold uppercase tracking-widest backdrop-blur">
              Desliza para recorrer las 5 escenas ↓
            </span>
          </div>
        </div>
      </div>
    </section>

    <!-- 2. MAPA ANIMADO INTERACTIVO: CÓMO FUNCIONAN NUESTROS TRANSPORTES -->
    <section id="red-en-vivo" class="py-16 lg:py-20 px-4 sm:px-6 bg-slate-950 text-white border-b border-slate-800">
      <div class="max-w-7xl mx-auto">
        <div class="flex flex-wrap items-end justify-between gap-4 mb-8">
          <div class="max-w-2xl">
            <span class="text-xs font-semibold uppercase tracking-wider text-sky-400">Simulación Operativa del Corredor</span>
            <h2 class="font-display text-2xl sm:text-3xl font-bold mt-2">
              Cómo operan nuestras rutas entre Los Mochis y Guadalajara
            </h2>
            <p class="text-sm text-slate-400 mt-2">
              Selecciona cualquier hub del mapa para inspeccionar flota asignada, frecuencias y cobertura GPS en tiempo real.
            </p>
          </div>
          <div class="flex flex-wrap gap-2" role="group" aria-label="Seleccionar hub del corredor">
            <button type="button" data-hub="mochis" class="corridor-hub-btn btn-tactile px-3 py-1.5 rounded-lg text-xs font-semibold border border-slate-700 bg-slate-900 text-slate-200">Los Mochis</button>
            <button type="button" data-hub="culiacan" class="corridor-hub-btn btn-tactile px-3 py-1.5 rounded-lg text-xs font-semibold border border-slate-700 bg-slate-900 text-slate-200">Culiacán</button>
            <button type="button" data-hub="mazatlan" class="corridor-hub-btn btn-tactile px-3 py-1.5 rounded-lg text-xs font-semibold border border-sky-600 bg-sky-600 text-white">Mazatlán</button>
            <button type="button" data-hub="tepic" class="corridor-hub-btn btn-tactile px-3 py-1.5 rounded-lg text-xs font-semibold border border-slate-700 bg-slate-900 text-slate-200">Tepic</button>
            <button type="button" data-hub="guadalajara" class="corridor-hub-btn btn-tactile px-3 py-1.5 rounded-lg text-xs font-semibold border border-slate-700 bg-slate-900 text-slate-200">Guadalajara</button>
          </div>
        </div>

        <div class="grid lg:grid-cols-12 gap-8 items-center">
          <!-- Mapa SVG animado con trayectorias y vehículos en movimiento -->
          <div class="lg:col-span-8 rounded-2xl bg-slate-900 border border-slate-800 p-4 sm:p-6 overflow-hidden">
            <svg viewBox="0 0 820 340" class="w-full h-auto" role="img" aria-label="Mapa animado del corredor Los Mochis, Culiacán, Mazatlán, Tepic y Guadalajara">
              <!-- Retícula radar -->
              <g stroke="#1E293B" stroke-width="1">
                <line x1="0" y1="85" x2="820" y2="85"/>
                <line x1="0" y1="170" x2="820" y2="170"/>
                <line x1="0" y1="255" x2="820" y2="255"/>
                <line x1="164" y1="0" x2="164" y2="340"/>
                <line x1="328" y1="0" x2="328" y2="340"/>
                <line x1="492" y1="0" x2="492" y2="340"/>
                <line x1="656" y1="0" x2="656" y2="340"/>
              </g>

              <!-- Franja costa Pacífico -->
              <path d="M0 245 Q180 230 340 265 T820 315 L820 340 L0 340 Z" fill="#0C4A6E" fill-opacity="0.32"/>

              <!-- Ruta base -->
              <path id="pacificRoutePath" d="M80 78 C170 95 215 130 265 148 C340 176 385 205 440 212 C515 220 565 200 615 218 C675 238 710 246 755 246"
                    fill="none" stroke="#334155" stroke-width="10" stroke-linecap="round"/>
              <!-- Flujo animado de telemetría -->
              <path d="M80 78 C170 95 215 130 265 148 C340 176 385 205 440 212 C515 220 565 200 615 218 C675 238 710 246 755 246"
                    fill="none" stroke="#38BDF8" stroke-width="3" stroke-linecap="round" class="corridor-flow"/>

              <!-- Unidad 1 animada (Ejecutivo) -->
              <g>
                <circle r="8" fill="#0284C7" stroke="#FFFFFF" stroke-width="2">
                  <animateMotion dur="9s" repeatCount="indefinite" path="M80 78 C170 95 215 130 265 148 C340 176 385 205 440 212 C515 220 565 200 615 218 C675 238 710 246 755 246"/>
                </circle>
              </g>
              <!-- Unidad 2 animada (Carga/Logística en sentido inverso) -->
              <g>
                <circle r="7" fill="#38BDF8" stroke="#0F172A" stroke-width="2">
                  <animateMotion dur="11s" repeatCount="indefinite" path="M755 246 C710 246 675 238 615 218 C565 200 515 220 440 212 C385 205 340 176 265 148 C215 130 170 95 80 78"/>
                </circle>
              </g>

              <!-- Nodos de las 5 ciudades -->
              <g class="cursor-pointer corridor-hub-btn" data-hub="mochis">
                <circle cx="80" cy="78" r="10" fill="#38BDF8" fill-opacity="0.25" class="hub-pulse"/>
                <circle cx="80" cy="78" r="7" fill="#38BDF8" stroke="#FFFFFF" stroke-width="2"/>
                <text x="80" y="54" text-anchor="middle" fill="#F8FAFC" font-size="13" font-weight="700">Los Mochis</text>
              </g>

              <g class="cursor-pointer corridor-hub-btn" data-hub="culiacan">
                <circle cx="265" cy="148" r="10" fill="#38BDF8" fill-opacity="0.25" class="hub-pulse"/>
                <circle cx="265" cy="148" r="7" fill="#38BDF8" stroke="#FFFFFF" stroke-width="2"/>
                <text x="265" y="124" text-anchor="middle" fill="#F8FAFC" font-size="13" font-weight="700">Culiacán</text>
              </g>

              <g class="cursor-pointer corridor-hub-btn" data-hub="mazatlan">
                <circle cx="440" cy="212" r="13" fill="#0284C7" fill-opacity="0.35" class="hub-pulse"/>
                <circle cx="440" cy="212" r="9" fill="#0284C7" stroke="#FFFFFF" stroke-width="2.5"/>
                <text x="440" y="186" text-anchor="middle" fill="#FFFFFF" font-size="14" font-weight="700">Mazatlán (Hub)</text>
              </g>

              <g class="cursor-pointer corridor-hub-btn" data-hub="tepic">
                <circle cx="615" cy="218" r="10" fill="#38BDF8" fill-opacity="0.25" class="hub-pulse"/>
                <circle cx="615" cy="218" r="7" fill="#38BDF8" stroke="#FFFFFF" stroke-width="2"/>
                <text x="615" y="194" text-anchor="middle" fill="#F8FAFC" font-size="13" font-weight="700">Tepic</text>
              </g>

              <g class="cursor-pointer corridor-hub-btn" data-hub="guadalajara">
                <circle cx="755" cy="246" r="10" fill="#38BDF8" fill-opacity="0.25" class="hub-pulse"/>
                <circle cx="755" cy="246" r="8" fill="#0284C7" stroke="#FFFFFF" stroke-width="2"/>
                <text x="748" y="220" text-anchor="middle" fill="#F8FAFC" font-size="13" font-weight="700">Guadalajara</text>
              </g>
            </svg>

            <div class="mt-4 pt-4 border-t border-slate-800 grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs text-slate-300">
              <div class="p-2.5 rounded-lg bg-slate-950 border border-slate-800">
                <span class="block text-[10px] uppercase text-sky-400 font-semibold">Paso 1</span>
                Cotización y reserva digital
              </div>
              <div class="p-2.5 rounded-lg bg-slate-950 border border-slate-800">
                <span class="block text-[10px] uppercase text-sky-400 font-semibold">Paso 2</span>
                Asignación de unidad y QR
              </div>
              <div class="p-2.5 rounded-lg bg-slate-950 border border-slate-800">
                <span class="block text-[10px] uppercase text-sky-400 font-semibold">Paso 3</span>
                Telemetría satelital 24/7
              </div>
              <div class="p-2.5 rounded-lg bg-slate-950 border border-slate-800">
                <span class="block text-[10px] uppercase text-sky-400 font-semibold">Paso 4</span>
                Arribo puntual verificado
              </div>
            </div>
          </div>

          <!-- Panel de telemetría en vivo del Hub seleccionado -->
          <div class="lg:col-span-4 rounded-2xl bg-slate-900 border border-slate-800 p-6 space-y-4" aria-live="polite">
            <div class="flex items-center justify-between">
              <span id="hubCode" class="num-tabular px-2.5 py-1 rounded bg-sky-600 text-white text-xs font-bold">HUB-MZT</span>
              <span class="text-xs text-emerald-400 font-semibold">● GPS EN LÍNEA</span>
            </div>
            <h3 id="hubCity" class="font-display text-xl font-bold text-white">Mazatlán, Sinaloa (Matriz)</h3>
            <div class="space-y-3 text-xs">
              <div class="p-3 rounded-lg bg-slate-950 border border-slate-800">
                <span class="block text-slate-400 uppercase text-[10px] font-semibold">Rutas conectadas</span>
                <p id="hubRoutes" class="text-slate-100 mt-1 font-medium"></p>
              </div>
              <div class="p-3 rounded-lg bg-slate-950 border border-slate-800">
                <span class="block text-slate-400 uppercase text-[10px] font-semibold">Flota y capacidad</span>
                <p id="hubFleet" class="text-slate-100 mt-1 font-medium"></p>
              </div>
              <div class="p-3 rounded-lg bg-slate-950 border border-slate-800">
                <span class="block text-slate-400 uppercase text-[10px] font-semibold">Frecuencias</span>
                <p id="hubSchedule" class="num-tabular text-slate-100 mt-1 font-medium"></p>
              </div>
              <div class="p-3 rounded-lg bg-slate-950 border border-slate-800">
                <span class="block text-slate-400 uppercase text-[10px] font-semibold">Estado satelital</span>
                <p id="hubTelemetry" class="text-sky-400 mt-1 font-medium"></p>
              </div>
            </div>
            <button id="hubQuoteBtn" type="button" data-select-servicio="Primera Clase"
                    class="btn-elegir-servicio btn-tactile w-full py-2.5 rounded-lg bg-sky-600 hover:bg-sky-700 text-white text-xs font-semibold">
              Cotizar desde este Hub
            </button>
          </div>
        </div>
      </div>
    </section>

    <!-- 3. ACERCA DE -->
    <section id="acerca" class="py-16 lg:py-20 px-4 sm:px-6 max-w-7xl mx-auto">
      <div class="grid lg:grid-cols-12 gap-10 items-center">
        <div class="lg:col-span-5">
          <div class="aspect-[16/10] w-full rounded-xl overflow-hidden border border-slate-200 dark:border-slate-800 bg-slate-200 dark:bg-slate-900">
            <img src="https://images.unsplash.com/photo-1519003722824-194d4455a60c?auto=format&fit=crop&w=1200&q=85"
                 alt="Autopista regional de transporte de carga y pasajeros"
                 width="1200" height="750" loading="lazy"
                 class="w-full h-full object-cover" />
          </div>
        </div>
        <div class="lg:col-span-7">
          <span class="text-xs font-semibold uppercase tracking-wider text-sky-600 dark:text-sky-400">Acerca de Nosotros</span>
          <h2 class="font-display text-2xl sm:text-3xl font-bold text-slate-950 dark:text-white mt-2 mb-4">
            Infraestructura terrestre diseñada para precisión empresarial
          </h2>
          <p class="text-slate-600 dark:text-slate-300 leading-relaxed mb-4">
            Fundada en Mazatlán, Sinaloa, <strong>Rutas del Pacífico</strong> opera una flota de última generación enfocada en conectar los centros industriales, académicos y turísticos de Sinaloa, Nayarit y Jalisco.
          </p>
          <p class="text-slate-600 dark:text-slate-300 leading-relaxed mb-8">
            Integramos control de tráfico GPS 24/7, mantenimiento predictivo, facturación CFDI 4.0 y gestión digital desde un entorno Linux contenerizado.
          </p>
          <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
            <div class="p-4 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800">
              <p class="num-tabular text-2xl font-bold text-sky-600 dark:text-sky-400">+45</p>
              <p class="text-xs text-slate-600 dark:text-slate-400 mt-1">Unidades activas</p>
            </div>
            <div class="p-4 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800">
              <p class="num-tabular text-2xl font-bold text-sky-600 dark:text-sky-400">98.4%</p>
              <p class="text-xs text-slate-600 dark:text-slate-400 mt-1">Puntualidad real</p>
            </div>
            <div class="p-4 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800">
              <p class="num-tabular text-2xl font-bold text-sky-600 dark:text-sky-400"><?= count($terminales) ?: 4 ?></p>
              <p class="text-xs text-slate-600 dark:text-slate-400 mt-1">Terminales propias</p>
            </div>
            <div class="p-4 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800">
              <p class="num-tabular text-2xl font-bold text-sky-600 dark:text-sky-400">24/7</p>
              <p class="text-xs text-slate-600 dark:text-slate-400 mt-1">Monitoreo GPS</p>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- 4. ORGANIGRAMA INTERACTIVO (MYSQL: miembros) -->
    <section id="organigrama" class="py-16 lg:py-20 px-4 sm:px-6 bg-white dark:bg-slate-900 border-y border-slate-200 dark:border-slate-800">
      <div class="max-w-7xl mx-auto">
        <div class="text-center max-w-2xl mx-auto mb-8">
          <span class="text-xs font-semibold uppercase tracking-wider text-sky-600 dark:text-sky-400">Estructura Corporativa</span>
          <h2 class="font-display text-2xl sm:text-3xl font-bold text-slate-950 dark:text-white mt-2">Organigrama Interactivo</h2>
          <p class="text-sm text-slate-600 dark:text-slate-400 mt-2">
            Filtra por departamento o haz clic en cada integrante para consultar su correo corporativo desde MySQL.
          </p>
        </div>

        <div class="flex flex-wrap justify-center gap-2 mb-10" id="orgFiltros" role="group" aria-label="Filtrar organigrama por departamento">
          <button type="button" data-dep="ALL" aria-pressed="true"
                  class="org-filter-btn btn-tactile px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-sky-600 text-white border border-sky-600">
            Todos (<?= count($miembros) ?>)
          </button>
          <?php foreach ($departamentos as $dep): ?>
            <button type="button" data-dep="<?= e($dep) ?>" aria-pressed="false"
                    class="org-filter-btn btn-tactile px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 hover:border-sky-500">
              <?= e($dep) ?>
            </button>
          <?php endforeach; ?>
        </div>

        <?php if ($director !== null): ?>
          <div class="flex flex-col items-center tilt-stage">
            <button type="button"
                    class="org-card tilt-card btn-tactile w-full max-w-sm text-left p-5 rounded-xl bg-slate-950 text-white border-2 border-sky-600"
                    data-dep="<?= e($director['departamento']) ?>"
                    data-nombre="<?= e($director['nombre']) ?>"
                    data-puesto="<?= e($director['puesto']) ?>"
                    data-correo="<?= e($director['correo']) ?>">
              <span class="inline-block px-2.5 py-0.5 text-[11px] font-semibold rounded bg-sky-600 text-white mb-2">
                Nivel 1 • <?= e($director['departamento']) ?>
              </span>
              <h3 class="text-base font-bold"><?= e($director['nombre']) ?></h3>
              <p class="text-sm text-sky-400 font-medium mt-0.5"><?= e($director['puesto']) ?></p>
              <p class="text-xs text-slate-400 mt-2"><?= e($director['correo']) ?></p>
            </button>
            <div class="w-0.5 h-8 bg-slate-300 dark:bg-slate-700" aria-hidden="true"></div>
            <div class="hidden md:block w-3/4 h-0.5 bg-slate-300 dark:bg-slate-700 mb-6" aria-hidden="true"></div>
          </div>
        <?php endif; ?>

        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5 mt-2 tilt-stage">
          <?php foreach ($equipoOperativo as $m): ?>
            <button type="button"
                    class="org-card tilt-card btn-tactile text-left p-5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 hover:border-sky-500"
                    data-dep="<?= e($m['departamento']) ?>"
                    data-nombre="<?= e($m['nombre']) ?>"
                    data-puesto="<?= e($m['puesto']) ?>"
                    data-correo="<?= e($m['correo']) ?>">
              <span class="inline-block px-2.5 py-0.5 text-[11px] font-semibold rounded bg-slate-200 dark:bg-slate-800 text-slate-800 dark:text-slate-200 mb-2">
                <?= e($m['departamento']) ?>
              </span>
              <h3 class="text-base font-bold text-slate-900 dark:text-white"><?= e($m['nombre']) ?></h3>
              <p class="text-sm text-sky-600 dark:text-sky-400 font-medium mt-0.5"><?= e($m['puesto']) ?></p>
              <p class="text-xs text-slate-500 dark:text-slate-400 mt-2"><?= e($m['correo']) ?></p>
            </button>
          <?php endforeach; ?>
        </div>

        <div id="orgDetalle" aria-live="polite" class="mt-8 p-5 rounded-xl bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 hidden">
          <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
              <p class="text-xs font-semibold uppercase text-sky-600 dark:text-sky-400" id="orgDetDep"></p>
              <h4 class="text-lg font-bold text-slate-900 dark:text-white" id="orgDetNombre"></h4>
              <p class="text-sm text-slate-600 dark:text-slate-300" id="orgDetPuesto"></p>
            </div>
            <a id="orgDetMail" href="#" class="btn-tactile px-4 py-2 rounded-lg bg-sky-600 hover:bg-sky-700 text-white text-xs font-semibold">
              Contactar por Correo
            </a>
          </div>
        </div>
      </div>
    </section>

    <!-- 5. MISIÓN, VISIÓN Y VALORES -->
    <section id="identidad" class="py-16 lg:py-20 px-4 sm:px-6 max-w-7xl mx-auto">
      <div class="text-center max-w-2xl mx-auto mb-10">
        <span class="text-xs font-semibold uppercase tracking-wider text-sky-600 dark:text-sky-400">Filosofía Empresarial</span>
        <h2 class="font-display text-2xl sm:text-3xl font-bold text-slate-950 dark:text-white mt-2">Misión, Visión y Valores</h2>
      </div>

      <div class="grid md:grid-cols-3 gap-6 tilt-stage">
        <div class="tilt-card p-6 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800">
          <h3 class="text-lg font-bold text-sky-600 dark:text-sky-400 mb-3">Misión</h3>
          <p class="text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
            Brindar soluciones de transporte terrestre seguro, puntual y confortable en la región del Pacífico mexicano, impulsando la movilidad de personas y mercancías con tecnología operativa confiable.
          </p>
        </div>
        <div class="tilt-card p-6 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800">
          <h3 class="text-lg font-bold text-sky-600 dark:text-sky-400 mb-3">Visión</h3>
          <p class="text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
            Consolidarnos como la línea de transporte regional líder del noroeste y occidente de México, reconocida por su excelencia operativa, transformación digital y eficiencia energética.
          </p>
        </div>
        <div class="tilt-card p-6 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800">
          <h3 class="text-lg font-bold text-sky-600 dark:text-sky-400 mb-3">Valores</h3>
          <ul class="text-sm text-slate-600 dark:text-slate-300 space-y-2">
            <li><strong>Seguridad:</strong> Protocolos estrictos de mantenimiento preventivo.</li>
            <li><strong>Puntualidad:</strong> Cumplimiento medible en cada salida.</li>
            <li><strong>Transparencia:</strong> Tarifas claras con facturación CFDI 4.0.</li>
            <li><strong>Sostenibilidad:</strong> Flota Euro VI de bajas emisiones.</li>
          </ul>
        </div>
      </div>
    </section>

    <!-- 6. FLOTA REAL CON ESPECIFICACIONES (MYSQL: flota) Y RUTAS ACTIVAS -->
    <section id="servicios" class="py-16 lg:py-20 px-4 sm:px-6 bg-white dark:bg-slate-900 border-y border-slate-200 dark:border-slate-800">
      <div class="max-w-7xl mx-auto">
        <div class="text-center max-w-2xl mx-auto mb-12">
          <span class="text-xs font-semibold uppercase tracking-wider text-sky-600 dark:text-sky-400">Flota y Divisiones de Servicio</span>
          <h2 class="font-display text-2xl sm:text-3xl font-bold text-slate-950 dark:text-white mt-2">
            Unidades Reales, Capacidad Técnica y Servicios
          </h2>
          <p class="text-sm text-slate-600 dark:text-slate-400 mt-2">
            Catálogo sincronizado con la tabla <code>flota</code> de MySQL. Pasa el cursor sobre cada unidad para ver el efecto de perspectiva 3D.
          </p>
        </div>

        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-14 tilt-stage">
          <?php foreach ($flota as $u): ?>
            <article class="tilt-card rounded-xl overflow-hidden bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 flex flex-col">
              <div class="relative aspect-[16/10] w-full bg-slate-200 dark:bg-slate-900">
                <img src="<?= e((string)$u['imagen_url']) ?>" alt="<?= e((string)$u['modelo']) ?>" width="1200" height="750" loading="lazy" class="w-full h-full object-cover" />
                <span class="num-tabular absolute top-2.5 left-2.5 px-2.5 py-0.5 rounded bg-slate-950/90 text-white text-[11px] font-semibold">
                  <?= e((string)$u['codigo_unidad']) ?>
                </span>
                <span class="absolute top-2.5 right-2.5 px-2.5 py-0.5 rounded text-[11px] font-semibold <?= $u['gps_estado'] === 'Disponible' ? 'bg-emerald-600 text-white' : 'bg-sky-600 text-white' ?>">
                  <?= e((string)$u['gps_estado']) ?>
                </span>
              </div>

              <div class="p-5 flex-1 flex flex-col">
                <span class="inline-block self-start px-2 py-0.5 text-[11px] font-semibold rounded bg-sky-100 dark:bg-sky-950 text-sky-700 dark:text-sky-300 mb-2">
                  <?= e((string)$u['tipo_servicio']) ?>
                </span>
                <h3 class="font-display text-base font-bold text-slate-950 dark:text-white mb-2"><?= e((string)$u['modelo']) ?></h3>

                <!-- Especificaciones técnicas reales -->
                <div class="grid grid-cols-2 gap-2 text-[11px] mb-3">
                  <div class="p-2 rounded bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800">
                    <span class="block text-slate-500">Pasajeros</span>
                    <strong class="num-tabular text-slate-900 dark:text-white"><?= (int)$u['capacidad_pasajeros'] ?> plazas</strong>
                  </div>
                  <div class="p-2 rounded bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800">
                    <span class="block text-slate-500">Carga útil</span>
                    <strong class="num-tabular text-slate-900 dark:text-white"><?= number_format((int)$u['capacidad_carga_kg']) ?> kg</strong>
                  </div>
                </div>

                <p class="text-[11px] font-semibold text-sky-700 dark:text-sky-400 mb-1.5">
                  Motor: <?= e((string)$u['motor']) ?>
                </p>
                <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed flex-1 mb-4">
                  <?= e((string)$u['amenidades']) ?>
                </p>

                <button type="button"
                        data-select-servicio="<?= e((string)$u['tipo_servicio']) ?>"
                        class="btn-elegir-servicio btn-tactile w-full py-2.5 px-3 rounded-lg bg-slate-950 dark:bg-sky-600 hover:bg-sky-600 dark:hover:bg-sky-500 text-white text-xs font-semibold">
                  Cotizar <?= e((string)$u['tipo_servicio']) ?>
                </button>
              </div>
            </article>
          <?php endforeach; ?>
        </div>

        <div class="flex flex-wrap items-end justify-between gap-4 mb-5">
          <div>
            <h3 class="font-display text-xl font-bold text-slate-950 dark:text-white">Rutas Activas Sincronizadas con MySQL</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Horarios, tarifas y asientos disponibles en tiempo real.</p>
          </div>
          <label class="sr-only" for="filtroRuta">Filtrar rutas por ciudad o código</label>
          <input id="filtroRuta" type="search" placeholder="Filtrar por ciudad o código..."
                 class="px-4 py-2 text-sm rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-900 dark:text-white" />
        </div>

        <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-950">
          <table class="w-full text-left border-collapse text-sm">
            <thead class="bg-slate-950 dark:bg-slate-800 text-white">
              <tr>
                <th scope="col" class="py-3 px-4 font-semibold">Código</th>
                <th scope="col" class="py-3 px-4 font-semibold">Origen - Destino</th>
                <th scope="col" class="py-3 px-4 font-semibold">Categoría</th>
                <th scope="col" class="py-3 px-4 font-semibold">Horarios</th>
                <th scope="col" class="py-3 px-4 font-semibold">Duración</th>
                <th scope="col" class="py-3 px-4 font-semibold">Tarifa Base</th>
                <th scope="col" class="py-3 px-4 font-semibold">Disponibles</th>
              </tr>
            </thead>
            <tbody id="tablaRutas" class="divide-y divide-slate-200 dark:divide-slate-800">
              <?php foreach ($rutas as $r): ?>
                <tr class="fila-ruta hover:bg-slate-50 dark:hover:bg-slate-900">
                  <td class="num-tabular py-3 px-4 font-semibold text-sky-600 dark:text-sky-400"><?= e($r['codigo']) ?></td>
                  <td class="py-3 px-4 font-medium"><?= e($r['origen']) ?> - <?= e($r['destino']) ?></td>
                  <td class="py-3 px-4">
                    <span class="px-2 py-0.5 text-xs rounded bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                      <?= e($r['categoria']) ?>
                    </span>
                  </td>
                  <td class="num-tabular py-3 px-4 text-slate-600 dark:text-slate-300"><?= e($r['horarios']) ?></td>
                  <td class="num-tabular py-3 px-4 text-slate-600 dark:text-slate-300"><?= e($r['duracion']) ?></td>
                  <td class="num-tabular py-3 px-4 font-semibold">$<?= number_format((float)$r['tarifa_mxn'], 2) ?> MXN</td>
                  <td class="num-tabular py-3 px-4"><?= (int)$r['asientos_disponibles'] ?> asientos</td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </section>

    <!-- 7. COTIZADOR CON ENVÍO REAL POR CORREO SMTP + MYSQL -->
    <section id="cotizador" class="py-16 lg:py-20 px-4 sm:px-6 max-w-7xl mx-auto">
      <div class="grid lg:grid-cols-12 gap-8 items-start">
        <div class="lg:col-span-5">
          <span class="text-xs font-semibold uppercase tracking-wider text-sky-600 dark:text-sky-400">Cotización Instantánea</span>
          <h2 class="font-display text-2xl sm:text-3xl font-bold text-slate-950 dark:text-white mt-2 mb-4">
            Calcula tu servicio y recibe tu cotización oficial por correo
          </h2>
          <p class="text-sm text-slate-600 dark:text-slate-300 leading-relaxed mb-6">
            Cada solicitud se guarda en MySQL con folio único y se envía automáticamente en formato HTML vía SMTP al correo del cliente. Grupos de 5 o más obtienen 8% de descuento corporativo.
          </p>

          <div class="p-6 rounded-xl bg-slate-950 text-white border border-slate-800">
            <p class="text-xs uppercase tracking-wider text-sky-400 font-semibold mb-4">Resumen Estimado en Vivo</p>
            <div class="space-y-2.5 text-sm">
              <div class="flex justify-between text-slate-300">
                <span>Servicio:</span>
                <strong id="prevServicio" class="text-white">Transporte Ejecutivo</strong>
              </div>
              <div class="flex justify-between text-slate-300">
                <span>Subtotal:</span>
                <span id="prevSubtotal" class="num-tabular">$0.00 MXN</span>
              </div>
              <div class="flex justify-between text-slate-300">
                <span>Descuento (8% en 5+):</span>
                <span id="prevDescuento" class="num-tabular text-emerald-400">-$0.00 MXN</span>
              </div>
              <div class="flex justify-between text-slate-300">
                <span>IVA (16%):</span>
                <span id="prevIva" class="num-tabular">$0.00 MXN</span>
              </div>
              <div class="pt-3 border-t border-slate-700 flex justify-between text-base font-bold">
                <span>Total estimado:</span>
                <span id="prevTotal" class="num-tabular text-sky-400">$0.00 MXN</span>
              </div>
            </div>
          </div>
        </div>

        <div class="lg:col-span-7 bg-white dark:bg-slate-900 p-6 sm:p-8 rounded-xl border border-slate-200 dark:border-slate-800">
          <h3 class="font-display text-lg font-bold text-slate-950 dark:text-white mb-5">Datos de Cotización</h3>
          <form id="formCotizador" class="grid sm:grid-cols-2 gap-4">
            <div>
              <label for="cotServicio" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Tipo de servicio</label>
              <select id="cotServicio" name="tipo_servicio" required
                      class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-900 dark:text-white">
                <option value="Transporte Ejecutivo">Transporte Ejecutivo</option>
                <option value="Primera Clase">Primera Clase (+15%)</option>
                <option value="Paquetería y Logística">Paquetería y Logística ($280/guía)</option>
                <option value="Renta de Unidades">Renta de Unidades ($9,800/unidad)</option>
              </select>
            </div>

            <div>
              <label for="cotRuta" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Ruta / Cobertura</label>
              <select id="cotRuta" name="ruta_id"
                      class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-900 dark:text-white">
                <option value="0" data-tarifa="520">Cobertura Regional General</option>
                <?php foreach ($rutas as $r): ?>
                  <option value="<?= (int)$r['id'] ?>" data-tarifa="<?= (float)$r['tarifa_mxn'] ?>">
                    <?= e($r['codigo']) ?> - <?= e($r['origen']) ?> a <?= e($r['destino']) ?> ($<?= number_format((float)$r['tarifa_mxn'], 2) ?>)
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div>
              <label for="cotNombre" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Nombre completo o empresa</label>
              <input id="cotNombre" type="text" name="cliente_nombre" required placeholder="Ej. Alexis Chicuate"
                     class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-900 dark:text-white" />
            </div>

            <div>
              <label for="cotCorreo" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Correo electrónico (recibe cotización)</label>
              <input id="cotCorreo" type="email" name="cliente_correo" required placeholder="cliente@empresa.com"
                     class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-900 dark:text-white" />
            </div>

            <div>
              <label for="cotTel" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Teléfono</label>
              <input id="cotTel" type="tel" name="cliente_telefono" placeholder="669-000-0000"
                     class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-900 dark:text-white" />
            </div>

            <div class="grid grid-cols-2 gap-3">
              <div>
                <label for="cotFecha" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Fecha</label>
                <input id="cotFecha" type="date" name="fecha_servicio" required value="<?= date('Y-m-d', strtotime('+1 day')) ?>"
                       class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-900 dark:text-white" />
              </div>
              <div>
                <label for="cotCantidad" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Cantidad</label>
                <input id="cotCantidad" type="number" name="cantidad" min="1" max="100" value="1" required
                       class="num-tabular w-full px-3 py-2 text-sm rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-900 dark:text-white" />
              </div>
            </div>

            <div class="sm:col-span-2">
              <label for="cotNotas" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Notas adicionales (opcional)</label>
              <textarea id="cotNotas" name="notas" rows="2" placeholder="Detalles de equipaje, itinerario grupal o requerimientos de facturación..."
                        class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-900 dark:text-white"></textarea>
            </div>

            <div class="sm:col-span-2">
              <button id="btnCotizar" type="submit"
                      class="magnetic-btn btn-tactile w-full py-3 bg-sky-600 hover:bg-sky-700 text-white font-semibold rounded-lg text-sm">
                Generar Cotización y Enviar por Correo
              </button>
            </div>
          </form>
          <div id="msgCotizador" role="status" aria-live="polite" class="mt-4 text-sm hidden p-4 rounded-lg border"></div>
        </div>
      </div>
    </section>

    <!-- 8. CONTACTO, TERMINALES Y MAPAS DE SUCURSALES (MYSQL) -->
    <section id="contacto" class="py-16 lg:py-20 px-4 sm:px-6 bg-slate-950 text-white border-t border-slate-800">
      <div class="max-w-7xl mx-auto grid lg:grid-cols-12 gap-10">
        <div class="lg:col-span-7 space-y-6">
          <div>
            <span class="text-xs font-semibold uppercase tracking-wider text-sky-400">Red de Atención</span>
            <h2 class="font-display text-2xl sm:text-3xl font-bold mt-2">Contacto, Terminales y Sucursales</h2>
          </div>

          <div class="grid sm:grid-cols-2 gap-4">
            <?php foreach ($terminales as $t): ?>
              <div class="p-4 rounded-xl bg-slate-900 border border-slate-800">
                <p class="font-semibold text-sky-400 text-sm"><?= e($t['nombre']) ?></p>
                <p class="text-xs text-slate-300 mt-1"><?= e($t['direccion']) ?>, <?= e($t['ciudad']) ?>, <?= e($t['estado']) ?></p>
                <p class="num-tabular text-xs text-slate-400 mt-2">Tel: <?= e($t['telefono']) ?> • <?= e($t['horario']) ?></p>
              </div>
            <?php endforeach; ?>
          </div>

          <?php if (!empty($sucursales)): ?>
            <div class="p-4 rounded-xl bg-slate-900 border border-slate-800">
              <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                <p class="text-xs font-semibold uppercase text-sky-400">Ubicación de Sucursales</p>
                <div class="flex flex-wrap gap-2">
                  <?php foreach ($sucursales as $idx => $suc): ?>
                    <button type="button"
                            data-map-url="<?= e($suc['mapa_url']) ?>"
                            class="btn-mapa btn-tactile px-3 py-1 rounded text-xs font-medium <?= $idx === 0 ? 'bg-sky-600 text-white' : 'bg-slate-950 text-slate-300 border border-slate-700' ?>">
                      <?= e($suc['nombre']) ?>
                    </button>
                  <?php endforeach; ?>
                </div>
              </div>
              <iframe id="mapaSucursal"
                      src="<?= e($sucursales[0]['mapa_url']) ?>"
                      title="Mapa de sucursal Rutas del Pacífico"
                      loading="lazy"
                      class="w-full h-56 rounded-lg border border-slate-800 bg-slate-950"></iframe>
            </div>
          <?php endif; ?>
        </div>

        <div class="lg:col-span-5 bg-slate-900 p-6 sm:p-8 rounded-xl border border-slate-800 self-start">
          <h3 class="font-display text-lg font-bold mb-1">Envíanos un Mensaje</h3>
          <p class="text-xs text-slate-400 mb-5">Tu solicitud se registra directamente en la base de datos MySQL.</p>
          <form id="formContacto" class="space-y-4">
            <div>
              <label for="conNombre" class="block text-xs text-slate-300 mb-1">Nombre completo</label>
              <input id="conNombre" type="text" name="nombre" required
                     class="w-full px-3 py-2 text-sm rounded-lg bg-slate-950 border border-slate-700 text-white" />
            </div>
            <div>
              <label for="conCorreo" class="block text-xs text-slate-300 mb-1">Correo electrónico</label>
              <input id="conCorreo" type="email" name="correo" required
                     class="w-full px-3 py-2 text-sm rounded-lg bg-slate-950 border border-slate-700 text-white" />
            </div>
            <div class="grid sm:grid-cols-2 gap-3">
              <div>
                <label for="conTel" class="block text-xs text-slate-300 mb-1">Teléfono</label>
                <input id="conTel" type="tel" name="telefono" placeholder="669-000-0000"
                       class="w-full px-3 py-2 text-sm rounded-lg bg-slate-950 border border-slate-700 text-white" />
              </div>
              <div>
                <label for="conSucursal" class="block text-xs text-slate-300 mb-1">Sucursal</label>
                <select id="conSucursal" name="sucursal_id" class="w-full px-3 py-2 text-sm rounded-lg bg-slate-950 border border-slate-700 text-white">
                  <option value="0">General</option>
                  <?php foreach ($sucursales as $suc): ?>
                    <option value="<?= (int)$suc['id'] ?>"><?= e($suc['nombre']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>
            <div>
              <label for="conMensaje" class="block text-xs text-slate-300 mb-1">Mensaje</label>
              <textarea id="conMensaje" name="mensaje" rows="3" required
                        class="w-full px-3 py-2 text-sm rounded-lg bg-slate-950 border border-slate-700 text-white"></textarea>
            </div>
            <button type="submit"
                    class="btn-tactile w-full py-2.5 bg-sky-600 hover:bg-sky-700 text-white font-semibold rounded-lg text-sm">
              Enviar Mensaje
            </button>
          </form>
          <div id="msgContacto" role="status" aria-live="polite" class="mt-4 text-sm hidden p-3 rounded-lg"></div>
        </div>
      </div>
    </section>
  </main>

  <footer class="bg-black text-slate-400 text-xs py-6 px-4 text-center border-t border-slate-800">
    Rutas del Pacífico S.A. de C.V. • Plataforma 3D en Docker (Apache/PHP 8.2, Python 3, Three.js, MySQL 8.2, phpMyAdmin, SFTP y ProFTPD) — FIMaz UAS
  </footer>

  <!-- WIDGET FLOTANTE DE CHAT EN VIVO (MYSQL: chat_mensajes) -->
  <div class="fixed bottom-4 right-4 z-50 flex flex-col items-end pointer-events-none">
    <div id="chatPanel" role="dialog" aria-label="Chat de Ventas y Soporte" data-open="false"
         class="chat-popover mb-3 w-[calc(100vw-2rem)] sm:w-96 rounded-xl overflow-hidden bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 shadow-2xl">
      <div class="bg-slate-950 text-white px-4 py-3 flex items-center justify-between border-b border-slate-800">
        <div>
          <p class="text-sm font-bold text-white">Chat de Ventas y Soporte</p>
          <p class="text-[11px] text-sky-400">En línea • Historial guardado en MySQL</p>
        </div>
        <button id="chatCloseBtn" type="button" aria-label="Cerrar ventana de chat" class="btn-tactile px-2 py-1 text-slate-400 hover:text-white text-lg leading-none">&times;</button>
      </div>

      <div id="chatMessages" aria-live="polite" class="p-4 h-72 overflow-y-auto space-y-3 bg-slate-50 dark:bg-slate-950 text-xs">
        <div class="p-3 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-slate-700 dark:text-slate-200">
          <strong class="block text-sky-600 dark:text-sky-400 mb-1">Asistente Rutas del Pacífico</strong>
          Hola, bienvenido. Pregúntame sobre horarios, tarifas, paquetería, renta de unidades o escribe "hablar con asesor".
        </div>
      </div>

      <div class="px-3 py-2 bg-white dark:bg-slate-900 border-t border-slate-200 dark:border-slate-800 flex flex-wrap gap-1.5">
        <button type="button" class="chat-quick btn-tactile px-2 py-1 text-[11px] rounded bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-sky-600 hover:text-white" data-q="¿Cuáles son sus tarifas?">Tarifas</button>
        <button type="button" class="chat-quick btn-tactile px-2 py-1 text-[11px] rounded bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-sky-600 hover:text-white" data-q="Horarios de salida">Horarios</button>
        <button type="button" class="chat-quick btn-tactile px-2 py-1 text-[11px] rounded bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-sky-600 hover:text-white" data-q="Información de paquetería">Paquetería</button>
        <button type="button" class="chat-quick btn-tactile px-2 py-1 text-[11px] rounded bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-sky-600 hover:text-white" data-q="Quiero hablar con asesor">Asesor</button>
      </div>

      <form id="formChatWidget" class="p-3 bg-white dark:bg-slate-900 border-t border-slate-200 dark:border-slate-800 space-y-2">
        <label class="sr-only" for="chatUserName">Tu nombre</label>
        <input id="chatUserName" type="text" placeholder="Tu nombre (opcional)"
               class="w-full px-3 py-1.5 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-white" />
        <div class="flex gap-2">
          <label class="sr-only" for="chatInput">Tu consulta</label>
          <input id="chatInput" type="text" required placeholder="Escribe tu consulta..."
                 class="flex-1 px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-white" />
          <button type="submit" class="btn-tactile px-3.5 py-2 rounded-lg bg-sky-600 hover:bg-sky-700 text-white text-xs font-semibold">
            Enviar
          </button>
        </div>
      </form>
    </div>

    <button id="chatToggleBtn" type="button" aria-expanded="false" aria-controls="chatPanel"
            class="pointer-events-auto btn-tactile flex items-center gap-2 px-4 py-3 rounded-full bg-sky-600 hover:bg-sky-700 text-white text-sm font-semibold shadow-lg">
      <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
      </svg>
      <span>Chat en Vivo</span>
    </button>
  </div>

  <script src="assets/frame_scrollytelling.js" defer></script>
  <script src="assets/app.js"></script>
</body>
</html>
