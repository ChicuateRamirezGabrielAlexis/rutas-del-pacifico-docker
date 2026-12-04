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
  <title>Rutas del Pacífico | Transporte Ejecutivo y Logística 3D</title>
  <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='14' fill='%230b1220'/%3E%3Cpath d='M12 46L26 18H44C50 18 53 22 51 28C49 34 44 36 37 36H29L24 46H12Z' fill='%23e11d48'/%3E%3Cpath d='M30 25H40C42 25 43 26.5 42.3 28.5C41.7 30.2 40 31 38 31H27.5L30 25Z' fill='%230b1220'/%3E%3Cpath d='M35 46L41 37H52L46 46H35Z' fill='%2338bdf8'/%3E%3C/svg%3E" />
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
    tailwind.config = {
      darkMode: 'class',
      theme: {
        extend: {
          fontFamily: {
            sans: ['Poppins', 'system-ui', 'sans-serif'],
            display: ['Space Grotesk', 'Poppins', 'system-ui', 'sans-serif'],
          }
        }
      }
    };
  </script>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="assets/motion.css" />
</head>
<body class="bg-slate-100 text-slate-900 dark:bg-slate-950 dark:text-slate-100 antialiased">

  <a href="#main-content" class="skip-link">Saltar al contenido principal</a>

  <!-- NAVEGACIÓN PRINCIPAL CON NUEVO LOGOTIPO CORPORATIVO -->
  <header class="sticky top-0 z-40 bg-white dark:bg-slate-900 border-b border-slate-200 dark:border-slate-800">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-2.5 flex items-center justify-between gap-3">
      <a href="#inicio" class="flex items-center gap-3 min-w-0" aria-label="Rutas del Pacífico - Inicio">
        <!-- Nuevo Logotipo Corporativo Arquitectónico RP -->
        <svg class="w-10 h-10 shrink-0" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
          <rect width="64" height="64" rx="14" class="fill-slate-950 dark:fill-slate-800"/>
          <rect x="2" y="2" width="60" height="60" rx="12" stroke="#E11D48" stroke-opacity="0.35" stroke-width="1.5"/>
          <path d="M13 47L26 17H43.5C49.5 17 52.8 21.2 50.8 27.6C49.1 33.1 44.3 36 37.5 36H29.5L24.8 47H13Z" fill="#E11D48"/>
          <path d="M30.2 24.5H39.8C42 24.5 43.1 25.9 42.4 28C41.8 29.8 40.1 30.8 38 30.8H27.6L30.2 24.5Z" class="fill-slate-950 dark:fill-slate-800"/>
          <path d="M34.5 47L40.5 37.5H51.5L45.5 47H34.5Z" fill="#38BDF8"/>
        </svg>
        <div class="min-w-0">
          <span class="font-display block text-base sm:text-lg font-bold tracking-tight text-slate-950 dark:text-white leading-none whitespace-nowrap">
            RUTAS DEL <span class="text-rose-600 dark:text-rose-500">PACÍFICO</span>
          </span>
          <span class="hidden sm:block text-[10px] font-semibold uppercase tracking-[0.14em] text-slate-500 dark:text-slate-400 mt-1 truncate">
            Movilidad Ejecutiva • Logística 24/7
          </span>
        </div>
      </a>

      <nav aria-label="Navegación principal" class="hidden xl:flex items-center gap-4 text-[13px] font-medium text-slate-600 dark:text-slate-300">
        <a href="#inicio" class="whitespace-nowrap hover:text-rose-600 dark:hover:text-rose-400">Inicio</a>
        <a href="#acerca" class="whitespace-nowrap hover:text-rose-600 dark:hover:text-rose-400">Acerca de</a>
        <a href="#organigrama" class="whitespace-nowrap hover:text-rose-600 dark:hover:text-rose-400">Organigrama</a>
        <a href="#identidad" class="whitespace-nowrap hover:text-rose-600 dark:hover:text-rose-400">Misión y Valores</a>
        <a href="#servicios" class="whitespace-nowrap hover:text-rose-600 dark:hover:text-rose-400">Flota y Servicios</a>
        <a href="#cotizador" class="whitespace-nowrap hover:text-rose-600 dark:hover:text-rose-400">Cotizador</a>
        <a href="#contacto" class="whitespace-nowrap hover:text-rose-600 dark:hover:text-rose-400">Contacto</a>
      </nav>

      <div class="flex items-center gap-2 shrink-0">
        <button id="themeToggle" type="button" aria-label="Cambiar modo claro u oscuro" aria-pressed="false"
                class="btn-tactile p-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:border-rose-500">
          <svg class="w-5 h-5 hidden dark:block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41"/>
          </svg>
          <svg class="w-5 h-5 block dark:hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>
          </svg>
        </button>

        <a href="#cotizador" class="magnetic-btn btn-tactile hidden sm:inline-flex items-center whitespace-nowrap px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-sm font-semibold">
          Cotizar Ahora
        </a>

        <button id="mobileMenuBtn" type="button" aria-label="Abrir menú de navegación" aria-expanded="false" aria-controls="mobileMenu"
                class="btn-tactile xl:hidden p-2 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200">
          <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path d="M4 6h16M4 12h16M4 18h16"/>
          </svg>
        </button>
      </div>
    </div>

    <nav id="mobileMenu" aria-label="Navegación móvil" data-open="false"
         class="mobile-drawer xl:hidden border-t border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 px-4 py-3">
      <div class="grid grid-cols-2 gap-2 text-sm font-medium text-slate-700 dark:text-slate-200">
        <a href="#inicio" class="py-2 px-2 rounded hover:bg-slate-100 dark:hover:bg-slate-800">Inicio</a>
        <a href="#acerca" class="py-2 px-2 rounded hover:bg-slate-100 dark:hover:bg-slate-800">Acerca de</a>
        <a href="#organigrama" class="py-2 px-2 rounded hover:bg-slate-100 dark:hover:bg-slate-800">Organigrama</a>
        <a href="#identidad" class="py-2 px-2 rounded hover:bg-slate-100 dark:hover:bg-slate-800">Misión y Valores</a>
        <a href="#servicios" class="py-2 px-2 rounded hover:bg-slate-100 dark:hover:bg-slate-800">Flota y Servicios</a>
        <a href="#cotizador" class="py-2 px-2 rounded hover:bg-slate-100 dark:hover:bg-slate-800">Cotizador</a>
        <a href="#contacto" class="py-2 px-2 rounded hover:bg-slate-100 dark:hover:bg-slate-800">Contacto</a>
      </div>
    </nav>
  </header>

  <?php if ($dbError !== ''): ?>
    <div role="alert" class="bg-rose-700 text-white text-sm px-4 py-2.5 text-center font-medium">
      Aviso de conexión MySQL: <?= e($dbError) ?>
    </div>
  <?php endif; ?>

  <main id="main-content">
    <!-- 1. INICIO: ESCENA 3D ISOMÉTRICA INTERACTIVA (INSPIRADA EN REFERENCIAS 1 Y 2) -->
    <section id="inicio" class="relative min-h-[640px] lg:min-h-[700px] overflow-hidden bg-slate-200 dark:bg-slate-950 border-b border-slate-300 dark:border-slate-800 flex items-center">
      <!-- Canvas WebGL 3D a pantalla completa (con respaldo fotográfico si WebGL falla) -->
      <div id="hero3dContainer" class="absolute inset-0 z-0">
        <img src="https://images.unsplash.com/photo-1601584115197-04ecc0da31d7?auto=format&fit=crop&w=1600&q=85"
             alt="Transporte y logística Rutas del Pacífico"
             class="w-full h-full object-cover opacity-80" />
      </div>

      <!-- Tarjeta Editorial Flotante (max-w-[540px] dentro de 680px, estilo Emons) -->
      <div class="relative z-10 max-w-7xl mx-auto w-full px-4 sm:px-6 py-16 lg:py-20 pointer-events-none">
        <div class="pointer-events-auto max-w-[540px] p-6 sm:p-8 rounded-2xl bg-white/95 dark:bg-slate-900/95 border border-slate-200 dark:border-slate-700 shadow-2xl">
          <div class="hero-stagger hero-stagger-1 inline-flex items-center gap-2 px-3 py-1 rounded-md bg-slate-950 dark:bg-rose-600 text-white text-[11px] font-semibold uppercase tracking-wider mb-4">
            <span class="w-2 h-2 rounded-full bg-sky-400"></span>
            Corredor 3D en Vivo • Sinaloa, Nayarit y Jalisco
          </div>

          <h1 class="hero-stagger hero-stagger-2 font-display text-3xl sm:text-4xl lg:text-[42px] font-bold leading-[1.06] tracking-tight text-slate-950 dark:text-white mb-4">
            TRANSPORTE EJECUTIVO Y LOGÍSTICA DEL PACÍFICO
          </h1>

          <p class="hero-stagger hero-stagger-3 text-slate-600 dark:text-slate-300 text-sm sm:text-base leading-relaxed mb-6">
            Operamos transporte ejecutivo, primera clase, paquetería empresarial y renta privada de unidades entre Mazatlán, Culiacán, Los Mochis, Tepic y Guadalajara con monitoreo satelital 24/7.
          </p>

          <div class="hero-stagger hero-stagger-4 flex flex-wrap gap-3 mb-5">
            <a href="#cotizador" class="magnetic-btn btn-tactile px-5 py-3 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-sm font-semibold">
              Cotizar con Envío a Correo
            </a>
            <a href="#red-en-vivo" class="magnetic-btn btn-tactile px-5 py-3 rounded-lg bg-slate-900 dark:bg-slate-800 hover:bg-slate-800 dark:hover:bg-slate-700 text-white text-sm font-semibold border border-slate-700">
              Ver Mapa de Operaciones
            </a>
          </div>

          <p class="text-[11px] text-slate-500 dark:text-slate-400">
            Mueve el cursor para inclinar la cámara 3D o cambia de vista abajo.
          </p>
        </div>

        <!-- Dock inferior de control 3D (Corredor / Hub Logístico / Escáner Telemetría) -->
        <div class="pointer-events-auto mt-6 inline-flex flex-wrap gap-2 p-1.5 rounded-xl bg-white/90 dark:bg-slate-900/90 border border-slate-300 dark:border-slate-700 shadow-lg"
             role="group" aria-label="Selector de vista de cámara 3D">
          <button type="button" data-mode="corredor" aria-pressed="true"
                  class="scene3d-mode-btn btn-tactile px-3.5 py-2 rounded-lg text-xs font-semibold bg-rose-600 text-white">
            01 · Corredor Pacífico 3D
          </button>
          <button type="button" data-mode="hub" aria-pressed="false"
                  class="scene3d-mode-btn btn-tactile px-3.5 py-2 rounded-lg text-xs font-semibold bg-white/90 dark:bg-slate-900/90 text-slate-800 dark:text-slate-200">
            02 · Terminal y Hub Logístico
          </button>
          <button type="button" data-mode="telemetria" aria-pressed="false"
                  class="scene3d-mode-btn btn-tactile px-3.5 py-2 rounded-lg text-xs font-semibold bg-white/90 dark:bg-slate-900/90 text-slate-800 dark:text-slate-200">
            03 · Escáner Telemetría GPS
          </button>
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
            <button type="button" data-hub="mazatlan" class="corridor-hub-btn btn-tactile px-3 py-1.5 rounded-lg text-xs font-semibold border border-rose-600 bg-rose-600 text-white">Mazatlán</button>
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
                <circle r="8" fill="#E11D48" stroke="#FFFFFF" stroke-width="2">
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
                <circle cx="440" cy="212" r="13" fill="#E11D48" fill-opacity="0.35" class="hub-pulse"/>
                <circle cx="440" cy="212" r="9" fill="#E11D48" stroke="#FFFFFF" stroke-width="2.5"/>
                <text x="440" y="186" text-anchor="middle" fill="#FFFFFF" font-size="14" font-weight="700">Mazatlán (Hub)</text>
              </g>

              <g class="cursor-pointer corridor-hub-btn" data-hub="tepic">
                <circle cx="615" cy="218" r="10" fill="#38BDF8" fill-opacity="0.25" class="hub-pulse"/>
                <circle cx="615" cy="218" r="7" fill="#38BDF8" stroke="#FFFFFF" stroke-width="2"/>
                <text x="615" y="194" text-anchor="middle" fill="#F8FAFC" font-size="13" font-weight="700">Tepic</text>
              </g>

              <g class="cursor-pointer corridor-hub-btn" data-hub="guadalajara">
                <circle cx="755" cy="246" r="10" fill="#38BDF8" fill-opacity="0.25" class="hub-pulse"/>
                <circle cx="755" cy="246" r="8" fill="#E11D48" stroke="#FFFFFF" stroke-width="2"/>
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
              <span id="hubCode" class="num-tabular px-2.5 py-1 rounded bg-rose-600 text-white text-xs font-bold">HUB-MZT</span>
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
                    class="btn-elegir-servicio btn-tactile w-full py-2.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold">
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
          <span class="text-xs font-semibold uppercase tracking-wider text-rose-600 dark:text-rose-400">Acerca de Nosotros</span>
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
              <p class="num-tabular text-2xl font-bold text-rose-600 dark:text-rose-400">+45</p>
              <p class="text-xs text-slate-600 dark:text-slate-400 mt-1">Unidades activas</p>
            </div>
            <div class="p-4 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800">
              <p class="num-tabular text-2xl font-bold text-rose-600 dark:text-rose-400">98.4%</p>
              <p class="text-xs text-slate-600 dark:text-slate-400 mt-1">Puntualidad real</p>
            </div>
            <div class="p-4 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800">
              <p class="num-tabular text-2xl font-bold text-rose-600 dark:text-rose-400"><?= count($terminales) ?: 4 ?></p>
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
          <span class="text-xs font-semibold uppercase tracking-wider text-rose-600 dark:text-rose-400">Estructura Corporativa</span>
          <h2 class="font-display text-2xl sm:text-3xl font-bold text-slate-950 dark:text-white mt-2">Organigrama Interactivo</h2>
          <p class="text-sm text-slate-600 dark:text-slate-400 mt-2">
            Filtra por departamento o haz clic en cada integrante para consultar su correo corporativo desde MySQL.
          </p>
        </div>

        <div class="flex flex-wrap justify-center gap-2 mb-10" id="orgFiltros" role="group" aria-label="Filtrar organigrama por departamento">
          <button type="button" data-dep="ALL" aria-pressed="true"
                  class="org-filter-btn btn-tactile px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-rose-600 text-white border border-rose-600">
            Todos (<?= count($miembros) ?>)
          </button>
          <?php foreach ($departamentos as $dep): ?>
            <button type="button" data-dep="<?= e($dep) ?>" aria-pressed="false"
                    class="org-filter-btn btn-tactile px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 hover:border-rose-500">
              <?= e($dep) ?>
            </button>
          <?php endforeach; ?>
        </div>

        <?php if ($director !== null): ?>
          <div class="flex flex-col items-center tilt-stage">
            <button type="button"
                    class="org-card tilt-card btn-tactile w-full max-w-sm text-left p-5 rounded-xl bg-slate-950 text-white border-2 border-rose-600"
                    data-dep="<?= e($director['departamento']) ?>"
                    data-nombre="<?= e($director['nombre']) ?>"
                    data-puesto="<?= e($director['puesto']) ?>"
                    data-correo="<?= e($director['correo']) ?>">
              <span class="inline-block px-2.5 py-0.5 text-[11px] font-semibold rounded bg-rose-600 text-white mb-2">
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
                    class="org-card tilt-card btn-tactile text-left p-5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 hover:border-rose-500"
                    data-dep="<?= e($m['departamento']) ?>"
                    data-nombre="<?= e($m['nombre']) ?>"
                    data-puesto="<?= e($m['puesto']) ?>"
                    data-correo="<?= e($m['correo']) ?>">
              <span class="inline-block px-2.5 py-0.5 text-[11px] font-semibold rounded bg-slate-200 dark:bg-slate-800 text-slate-800 dark:text-slate-200 mb-2">
                <?= e($m['departamento']) ?>
              </span>
              <h3 class="text-base font-bold text-slate-900 dark:text-white"><?= e($m['nombre']) ?></h3>
              <p class="text-sm text-rose-600 dark:text-rose-400 font-medium mt-0.5"><?= e($m['puesto']) ?></p>
              <p class="text-xs text-slate-500 dark:text-slate-400 mt-2"><?= e($m['correo']) ?></p>
            </button>
          <?php endforeach; ?>
        </div>

        <div id="orgDetalle" aria-live="polite" class="mt-8 p-5 rounded-xl bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 hidden">
          <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
              <p class="text-xs font-semibold uppercase text-rose-600 dark:text-rose-400" id="orgDetDep"></p>
              <h4 class="text-lg font-bold text-slate-900 dark:text-white" id="orgDetNombre"></h4>
              <p class="text-sm text-slate-600 dark:text-slate-300" id="orgDetPuesto"></p>
            </div>
            <a id="orgDetMail" href="#" class="btn-tactile px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold">
              Contactar por Correo
            </a>
          </div>
        </div>
      </div>
    </section>

    <!-- 5. MISIÓN, VISIÓN Y VALORES -->
    <section id="identidad" class="py-16 lg:py-20 px-4 sm:px-6 max-w-7xl mx-auto">
      <div class="text-center max-w-2xl mx-auto mb-10">
        <span class="text-xs font-semibold uppercase tracking-wider text-rose-600 dark:text-rose-400">Filosofía Empresarial</span>
        <h2 class="font-display text-2xl sm:text-3xl font-bold text-slate-950 dark:text-white mt-2">Misión, Visión y Valores</h2>
      </div>

      <div class="grid md:grid-cols-3 gap-6 tilt-stage">
        <div class="tilt-card p-6 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800">
          <h3 class="text-lg font-bold text-rose-600 dark:text-rose-400 mb-3">Misión</h3>
          <p class="text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
            Brindar soluciones de transporte terrestre seguro, puntual y confortable en la región del Pacífico mexicano, impulsando la movilidad de personas y mercancías con tecnología operativa confiable.
          </p>
        </div>
        <div class="tilt-card p-6 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800">
          <h3 class="text-lg font-bold text-rose-600 dark:text-rose-400 mb-3">Visión</h3>
          <p class="text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
            Consolidarnos como la línea de transporte regional líder del noroeste y occidente de México, reconocida por su excelencia operativa, transformación digital y eficiencia energética.
          </p>
        </div>
        <div class="tilt-card p-6 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800">
          <h3 class="text-lg font-bold text-rose-600 dark:text-rose-400 mb-3">Valores</h3>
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
          <span class="text-xs font-semibold uppercase tracking-wider text-rose-600 dark:text-rose-400">Flota y Divisiones de Servicio</span>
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
                <span class="inline-block self-start px-2 py-0.5 text-[11px] font-semibold rounded bg-rose-100 dark:bg-rose-950 text-rose-700 dark:text-rose-300 mb-2">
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
                        class="btn-elegir-servicio btn-tactile w-full py-2.5 px-3 rounded-lg bg-slate-950 dark:bg-rose-600 hover:bg-rose-600 dark:hover:bg-rose-500 text-white text-xs font-semibold">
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
                  <td class="num-tabular py-3 px-4 font-semibold text-rose-600 dark:text-rose-400"><?= e($r['codigo']) ?></td>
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
          <span class="text-xs font-semibold uppercase tracking-wider text-rose-600 dark:text-rose-400">Cotización Instantánea</span>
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
                <span id="prevTotal" class="num-tabular text-rose-400">$0.00 MXN</span>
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
                      class="magnetic-btn btn-tactile w-full py-3 bg-rose-600 hover:bg-rose-700 text-white font-semibold rounded-lg text-sm">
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
                            class="btn-mapa btn-tactile px-3 py-1 rounded text-xs font-medium <?= $idx === 0 ? 'bg-rose-600 text-white' : 'bg-slate-950 text-slate-300 border border-slate-700' ?>">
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
                    class="btn-tactile w-full py-2.5 bg-rose-600 hover:bg-rose-700 text-white font-semibold rounded-lg text-sm">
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
          <strong class="block text-rose-600 dark:text-sky-400 mb-1">Asistente Rutas del Pacífico</strong>
          Hola, bienvenido. Pregúntame sobre horarios, tarifas, paquetería, renta de unidades o escribe "hablar con asesor".
        </div>
      </div>

      <div class="px-3 py-2 bg-white dark:bg-slate-900 border-t border-slate-200 dark:border-slate-800 flex flex-wrap gap-1.5">
        <button type="button" class="chat-quick btn-tactile px-2 py-1 text-[11px] rounded bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-rose-600 hover:text-white" data-q="¿Cuáles son sus tarifas?">Tarifas</button>
        <button type="button" class="chat-quick btn-tactile px-2 py-1 text-[11px] rounded bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-rose-600 hover:text-white" data-q="Horarios de salida">Horarios</button>
        <button type="button" class="chat-quick btn-tactile px-2 py-1 text-[11px] rounded bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-rose-600 hover:text-white" data-q="Información de paquetería">Paquetería</button>
        <button type="button" class="chat-quick btn-tactile px-2 py-1 text-[11px] rounded bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-rose-600 hover:text-white" data-q="Quiero hablar con asesor">Asesor</button>
      </div>

      <form id="formChatWidget" class="p-3 bg-white dark:bg-slate-900 border-t border-slate-200 dark:border-slate-800 space-y-2">
        <label class="sr-only" for="chatUserName">Tu nombre</label>
        <input id="chatUserName" type="text" placeholder="Tu nombre (opcional)"
               class="w-full px-3 py-1.5 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-white" />
        <div class="flex gap-2">
          <label class="sr-only" for="chatInput">Tu consulta</label>
          <input id="chatInput" type="text" required placeholder="Escribe tu consulta..."
                 class="flex-1 px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-white" />
          <button type="submit" class="btn-tactile px-3.5 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold">
            Enviar
          </button>
        </div>
      </form>
    </div>

    <button id="chatToggleBtn" type="button" aria-expanded="false" aria-controls="chatPanel"
            class="pointer-events-auto btn-tactile flex items-center gap-2 px-4 py-3 rounded-full bg-rose-600 hover:bg-rose-700 text-white text-sm font-semibold shadow-lg">
      <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
      </svg>
      <span>Chat en Vivo</span>
    </button>
  </div>

  <script type="module" src="assets/scene3d.js"></script>
  <script src="assets/app.js"></script>
</body>
</html>
