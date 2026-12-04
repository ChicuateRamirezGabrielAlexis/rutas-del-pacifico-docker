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
$dbError    = '';

try {
    $pdo        = getDb();
    $rutas      = $pdo->query('SELECT * FROM rutas WHERE activa = 1 ORDER BY id ASC')->fetchAll();
    $terminales = $pdo->query('SELECT * FROM terminales ORDER BY id ASC')->fetchAll();
    $sucursales = $pdo->query('SELECT * FROM sucursales ORDER BY id ASC')->fetchAll();
    $miembros   = $pdo->query('SELECT * FROM miembros WHERE activo = 1 ORDER BY id ASC')->fetchAll();
} catch (Throwable $ex) {
    $dbError = $ex->getMessage();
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

$servicios = [
    [
        'nombre'      => 'Transporte Ejecutivo',
        'precio_base' => 520,
        'etiqueta'    => 'Desde $420 MXN',
        'imagen'      => 'https://images.unsplash.com/photo-1570125909232-eb263c188f7e?auto=format&fit=crop&w=900&q=80',
        'alt'         => 'Autobús de transporte ejecutivo en carretera',
        'descripcion' => 'Asientos ergonómicos reclinables, Wi-Fi satelital, conectores USB-C y salidas frecuentes entre las principales ciudades del Pacífico.',
    ],
    [
        'nombre'      => 'Primera Clase',
        'precio_base' => 780,
        'etiqueta'    => 'Servicio Superior',
        'imagen'      => 'https://images.unsplash.com/photo-1494515843206-f3117d3f51b7?auto=format&fit=crop&w=900&q=80',
        'alt'         => 'Unidad de primera clase para viajes regionales',
        'descripcion' => 'Cabina silenciosa de baja densidad, entretenimiento a bordo, refrigerio de cortesía y prioridad de abordaje en terminales.',
    ],
    [
        'nombre'      => 'Paquetería y Logística',
        'precio_base' => 280,
        'etiqueta'    => 'Desde $280 MXN',
        'imagen'      => 'https://images.unsplash.com/photo-1586528116311-ad8dd3c8310d?auto=format&fit=crop&w=900&q=80',
        'alt'         => 'Centro logístico de paquetería regional',
        'descripcion' => 'Envíos ocurre y entrega corporativa el mismo día entre Mazatlán, Culiacán, Los Mochis, Tepic y Guadalajara con rastreo GPS.',
    ],
    [
        'nombre'      => 'Renta de Unidades',
        'precio_base' => 9800,
        'etiqueta'    => 'Desde $9,800 MXN',
        'imagen'      => 'https://images.unsplash.com/photo-1469854523086-cc02fe5d8800?auto=format&fit=crop&w=900&q=80',
        'alt'         => 'Carretera escénica para viajes privados y turismo empresarial',
        'descripcion' => 'Autobuses privados de 42 plazas para congresos, traslados empresariales y giras turísticas con operador certificado y seguro.',
    ],
];
?>
<!DOCTYPE html>
<html lang="es" class="scroll-smooth">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="description" content="Rutas del Pacífico: transporte ejecutivo, primera clase, paquetería empresarial y renta privada de unidades entre Mazatlán, Culiacán, Los Mochis, Tepic y Guadalajara con monitoreo satelital 24/7." />
  <title>Rutas del Pacífico | Movilidad Ejecutiva y Logística Regional</title>
  <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 48 48'%3E%3Crect width='48' height='48' rx='10' fill='%230f172a'/%3E%3Cpath d='M10 32C15 24 22 22 28 25C32 27 35 24 38 17' stroke='%2338bdf8' stroke-width='3.5' stroke-linecap='round' fill='none'/%3E%3Ccircle cx='13' cy='32' r='3.5' fill='%23ffffff'/%3E%3Ccircle cx='36' cy='17' r='3.5' fill='%2338bdf8'/%3E%3C/svg%3E" />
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
          }
        }
      }
    };
  </script>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="assets/motion.css" />
</head>
<body class="bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-slate-100 antialiased">

  <a href="#main-content" class="skip-link">Saltar al contenido principal</a>

  <!-- NAVEGACIÓN PRINCIPAL -->
  <header class="sticky top-0 z-40 bg-white dark:bg-slate-900 border-b border-slate-200 dark:border-slate-800">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-3 flex items-center justify-between gap-3">
      <a href="#inicio" class="flex items-center gap-2.5 min-w-0" aria-label="Rutas del Pacífico - Inicio">
        <svg class="w-9 h-9 sm:w-10 sm:h-10 shrink-0" viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
          <rect width="48" height="48" rx="10" class="fill-slate-900 dark:fill-sky-500"/>
          <path d="M10 32C15 24 22 22 28 25C32 27 35 24 38 17" stroke="#38BDF8" class="dark:stroke-slate-950" stroke-width="3.2" stroke-linecap="round"/>
          <circle cx="13" cy="32" r="3.2" fill="#FFFFFF"/>
          <circle cx="36" cy="17" r="3.2" fill="#38BDF8" class="dark:fill-slate-950"/>
        </svg>
        <div class="min-w-0">
          <span class="block text-base sm:text-lg font-bold tracking-tight text-slate-900 dark:text-white leading-none whitespace-nowrap">
            Rutas del <span class="text-sky-600 dark:text-sky-400">Pacífico</span>
          </span>
          <span class="hidden sm:block text-[11px] font-medium text-slate-500 dark:text-slate-400 mt-1 truncate">
            Conectividad ejecutiva y logística
          </span>
        </div>
      </a>

      <nav aria-label="Navegación principal" class="hidden xl:flex items-center gap-4 text-[13px] font-medium text-slate-600 dark:text-slate-300">
        <a href="#inicio" class="whitespace-nowrap hover:text-sky-600 dark:hover:text-sky-400">Inicio</a>
        <a href="#acerca" class="whitespace-nowrap hover:text-sky-600 dark:hover:text-sky-400">Acerca de</a>
        <a href="#organigrama" class="whitespace-nowrap hover:text-sky-600 dark:hover:text-sky-400">Organigrama</a>
        <a href="#identidad" class="whitespace-nowrap hover:text-sky-600 dark:hover:text-sky-400">Misión y Valores</a>
        <a href="#servicios" class="whitespace-nowrap hover:text-sky-600 dark:hover:text-sky-400">Productos y Servicios</a>
        <a href="#cotizador" class="whitespace-nowrap hover:text-sky-600 dark:hover:text-sky-400">Cotizador</a>
        <a href="#contacto" class="whitespace-nowrap hover:text-sky-600 dark:hover:text-sky-400">Contacto</a>
      </nav>

      <div class="flex items-center gap-2 shrink-0">
        <button id="themeToggle" type="button" aria-label="Cambiar modo claro u oscuro" aria-pressed="false"
                class="btn-tactile p-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-200 dark:hover:bg-slate-700">
          <svg class="w-5 h-5 hidden dark:block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41"/>
          </svg>
          <svg class="w-5 h-5 block dark:hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>
          </svg>
        </button>

        <a href="#cotizador" class="btn-tactile hidden sm:inline-flex items-center whitespace-nowrap px-4 py-2 rounded-lg bg-sky-600 hover:bg-sky-700 text-white text-sm font-semibold">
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

    <!-- Menú móvil -->
    <nav id="mobileMenu" aria-label="Navegación móvil" data-open="false"
         class="mobile-drawer xl:hidden border-t border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 px-4 py-3">
      <div class="grid grid-cols-2 gap-2 text-sm font-medium text-slate-700 dark:text-slate-200">
        <a href="#inicio" class="py-2 px-2 rounded hover:bg-slate-100 dark:hover:bg-slate-800">Inicio</a>
        <a href="#acerca" class="py-2 px-2 rounded hover:bg-slate-100 dark:hover:bg-slate-800">Acerca de</a>
        <a href="#organigrama" class="py-2 px-2 rounded hover:bg-slate-100 dark:hover:bg-slate-800">Organigrama</a>
        <a href="#identidad" class="py-2 px-2 rounded hover:bg-slate-100 dark:hover:bg-slate-800">Misión y Valores</a>
        <a href="#servicios" class="py-2 px-2 rounded hover:bg-slate-100 dark:hover:bg-slate-800">Productos y Servicios</a>
        <a href="#cotizador" class="py-2 px-2 rounded hover:bg-slate-100 dark:hover:bg-slate-800">Cotizador</a>
        <a href="#contacto" class="py-2 px-2 rounded hover:bg-slate-100 dark:hover:bg-slate-800">Contacto</a>
      </div>
    </nav>
  </header>

  <?php if ($dbError !== ''): ?>
    <div role="alert" class="bg-red-700 text-white text-sm px-4 py-2.5 text-center font-medium">
      Aviso de conexión MySQL: <?= e($dbError) ?>
    </div>
  <?php endif; ?>

  <main id="main-content">
    <!-- 1. INICIO (HERO) -->
    <section id="inicio" class="bg-slate-900 dark:bg-slate-950 text-white py-16 lg:py-24 px-4 sm:px-6 border-b border-slate-800">
      <div class="max-w-7xl mx-auto grid lg:grid-cols-12 gap-10 items-center">
        <div class="lg:col-span-7 max-w-[680px]">
          <span class="hero-stagger hero-stagger-1 inline-block px-3 py-1 text-xs font-semibold uppercase tracking-wider bg-sky-600 text-white rounded-md mb-5">
            Corredor Noroeste y Occidente • Sinaloa, Nayarit y Jalisco
          </span>
          <h1 class="hero-stagger hero-stagger-2 text-3xl sm:text-4xl lg:text-5xl font-bold leading-[1.08] tracking-tight mb-5 text-white">
            Conectividad ejecutiva y logística de precisión en el corredor del Pacífico
          </h1>
          <p class="hero-stagger hero-stagger-3 text-slate-300 text-base sm:text-lg leading-relaxed mb-8">
            Operamos transporte ejecutivo, primera clase, paquetería empresarial y renta privada de unidades entre Mazatlán, Culiacán, Los Mochis, Tepic y Guadalajara con monitoreo satelital 24/7.
          </p>
          <div class="hero-stagger hero-stagger-4 flex flex-wrap gap-3">
            <a href="#cotizador" class="btn-tactile px-6 py-3 bg-sky-500 hover:bg-sky-400 text-slate-950 font-semibold rounded-lg text-sm">
              Solicitar Cotización por Correo
            </a>
            <a href="#servicios" class="btn-tactile px-6 py-3 bg-slate-800 hover:bg-slate-700 text-white font-semibold rounded-lg border border-slate-700 text-sm">
              Explorar Servicios y Rutas
            </a>
          </div>
        </div>

        <div class="lg:col-span-5">
          <div class="rounded-xl overflow-hidden border border-slate-700 bg-slate-800">
            <div class="aspect-[16/10] w-full bg-slate-800">
              <img src="https://images.unsplash.com/photo-1544620347-c4fd4a3d5957?auto=format&fit=crop&w=1200&q=80"
                   alt="Autobús ejecutivo de Rutas del Pacífico circulando por autopista"
                   width="1200" height="750"
                   class="w-full h-full object-cover" />
            </div>
            <div class="p-4 bg-slate-800 border-t border-slate-700 flex items-center justify-between text-xs text-slate-300">
              <span>Flota Euro VI con rastreo GPS 24/7</span>
              <span class="num-tabular font-semibold text-sky-400">98.4% puntualidad</span>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- 2. ACERCA DE -->
    <section id="acerca" class="py-16 lg:py-20 px-4 sm:px-6 max-w-7xl mx-auto">
      <div class="grid lg:grid-cols-12 gap-10 items-center">
        <div class="lg:col-span-5">
          <div class="aspect-[16/10] w-full rounded-xl overflow-hidden border border-slate-200 dark:border-slate-800 bg-slate-200 dark:bg-slate-900">
            <img src="https://images.unsplash.com/photo-1507525428034-b723cf961d3e?auto=format&fit=crop&w=1000&q=80"
                 alt="Corredor costero del Pacífico mexicano"
                 width="1000" height="625"
                 loading="lazy"
                 class="w-full h-full object-cover" />
          </div>
        </div>
        <div class="lg:col-span-7">
          <span class="text-xs font-semibold uppercase tracking-wider text-sky-600 dark:text-sky-400">Acerca de Nosotros</span>
          <h2 class="text-2xl sm:text-3xl font-bold text-slate-900 dark:text-white mt-2 mb-4">
            Movilidad empresarial nacida en Mazatlán para todo el Pacífico
          </h2>
          <p class="text-slate-600 dark:text-slate-300 leading-relaxed mb-4">
            Fundada en Mazatlán, Sinaloa, <strong>Rutas del Pacífico</strong> opera una red de autotransporte de pasajeros y logística regional diseñada para empresas, universidades y viajeros frecuentes.
          </p>
          <p class="text-slate-600 dark:text-slate-300 leading-relaxed mb-8">
            Cada unidad cuenta con telemetría GPS en tiempo real, mantenimiento preventivo certificado, conectividad Wi-Fi a bordo y terminales estratégicas con atención digital integrada.
          </p>
          <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
            <div class="p-4 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800">
              <p class="num-tabular text-2xl font-bold text-sky-600 dark:text-sky-400">+45</p>
              <p class="text-xs text-slate-600 dark:text-slate-400 mt-1">Unidades ejecutivas</p>
            </div>
            <div class="p-4 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800">
              <p class="num-tabular text-2xl font-bold text-sky-600 dark:text-sky-400">98.4%</p>
              <p class="text-xs text-slate-600 dark:text-slate-400 mt-1">Salidas puntuales</p>
            </div>
            <div class="p-4 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800">
              <p class="num-tabular text-2xl font-bold text-sky-600 dark:text-sky-400"><?= count($terminales) ?: 4 ?></p>
              <p class="text-xs text-slate-600 dark:text-slate-400 mt-1">Terminales propias</p>
            </div>
            <div class="p-4 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800">
              <p class="num-tabular text-2xl font-bold text-sky-600 dark:text-sky-400">24/7</p>
              <p class="text-xs text-slate-600 dark:text-slate-400 mt-1">Centro de control</p>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- 3. ORGANIGRAMA INTERACTIVO (MYSQL: miembros) -->
    <section id="organigrama" class="py-16 lg:py-20 px-4 sm:px-6 bg-white dark:bg-slate-900 border-y border-slate-200 dark:border-slate-800">
      <div class="max-w-7xl mx-auto">
        <div class="text-center max-w-2xl mx-auto mb-8">
          <span class="text-xs font-semibold uppercase tracking-wider text-sky-600 dark:text-sky-400">Estructura Corporativa</span>
          <h2 class="text-2xl sm:text-3xl font-bold text-slate-900 dark:text-white mt-2">Organigrama Interactivo</h2>
          <p class="text-sm text-slate-600 dark:text-slate-400 mt-2">
            Selecciona un departamento o haz clic en cualquier integrante para consultar su área y contacto corporativo desde MySQL.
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
          <div class="flex flex-col items-center">
            <button type="button"
                    class="org-card card-interactive btn-tactile w-full max-w-sm text-left p-5 rounded-xl bg-slate-900 dark:bg-slate-950 text-white border-2 border-sky-500"
                    data-dep="<?= e($director['departamento']) ?>"
                    data-nombre="<?= e($director['nombre']) ?>"
                    data-puesto="<?= e($director['puesto']) ?>"
                    data-correo="<?= e($director['correo']) ?>">
              <span class="inline-block px-2.5 py-0.5 text-[11px] font-semibold rounded bg-sky-600 text-white mb-2">
                Nivel 1 • <?= e($director['departamento']) ?>
              </span>
              <h3 class="text-base font-bold"><?= e($director['nombre']) ?></h3>
              <p class="text-sm text-sky-300 font-medium mt-0.5"><?= e($director['puesto']) ?></p>
              <p class="text-xs text-slate-400 mt-2"><?= e($director['correo']) ?></p>
            </button>
            <div class="w-0.5 h-8 bg-slate-300 dark:bg-slate-700" aria-hidden="true"></div>
            <div class="hidden md:block w-3/4 h-0.5 bg-slate-300 dark:bg-slate-700 mb-6" aria-hidden="true"></div>
          </div>
        <?php endif; ?>

        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5 mt-2">
          <?php foreach ($equipoOperativo as $m): ?>
            <button type="button"
                    class="org-card card-interactive btn-tactile text-left p-5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 hover:border-sky-500"
                    data-dep="<?= e($m['departamento']) ?>"
                    data-nombre="<?= e($m['nombre']) ?>"
                    data-puesto="<?= e($m['puesto']) ?>"
                    data-correo="<?= e($m['correo']) ?>">
              <span class="inline-block px-2.5 py-0.5 text-[11px] font-semibold rounded bg-sky-100 dark:bg-sky-900 text-sky-800 dark:text-sky-200 mb-2">
                <?= e($m['departamento']) ?>
              </span>
              <h3 class="text-base font-bold text-slate-900 dark:text-white"><?= e($m['nombre']) ?></h3>
              <p class="text-sm text-sky-700 dark:text-sky-400 font-medium mt-0.5"><?= e($m['puesto']) ?></p>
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

    <!-- 4. MISIÓN, VISIÓN Y VALORES -->
    <section id="identidad" class="py-16 lg:py-20 px-4 sm:px-6 max-w-7xl mx-auto">
      <div class="text-center max-w-2xl mx-auto mb-10">
        <span class="text-xs font-semibold uppercase tracking-wider text-sky-600 dark:text-sky-400">Filosofía Empresarial</span>
        <h2 class="text-2xl sm:text-3xl font-bold text-slate-900 dark:text-white mt-2">Misión, Visión y Valores</h2>
      </div>

      <div class="grid md:grid-cols-3 gap-6">
        <div class="p-6 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800">
          <h3 class="text-lg font-bold text-sky-600 dark:text-sky-400 mb-3">Misión</h3>
          <p class="text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
            Brindar soluciones de transporte terrestre seguro, puntual y confortable en la región del Pacífico mexicano, impulsando la movilidad de personas y mercancías con tecnología operativa confiable.
          </p>
        </div>
        <div class="p-6 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800">
          <h3 class="text-lg font-bold text-sky-600 dark:text-sky-400 mb-3">Visión</h3>
          <p class="text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
            Consolidarnos como la línea de transporte regional líder del noroeste y occidente de México, reconocida por su excelencia operativa, transformación digital y eficiencia energética.
          </p>
        </div>
        <div class="p-6 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800">
          <h3 class="text-lg font-bold text-sky-600 dark:text-sky-400 mb-3">Valores</h3>
          <ul class="text-sm text-slate-600 dark:text-slate-300 space-y-2">
            <li><strong>Seguridad:</strong> Protocolos estrictos de mantenimiento preventivo.</li>
            <li><strong>Puntualidad:</strong> Cumplimiento medible en cada salida.</li>
            <li><strong>Transparencia:</strong> Tarifas claras con facturación CFDI 4.0.</li>
            <li><strong>Sostenibilidad:</strong> Flota de bajas emisiones en renovación continua.</li>
          </ul>
        </div>
      </div>
    </section>

    <!-- 5. PRODUCTOS Y SERVICIOS + CATÁLOGO DE RUTAS (MYSQL) -->
    <section id="servicios" class="py-16 lg:py-20 px-4 sm:px-6 bg-white dark:bg-slate-900 border-y border-slate-200 dark:border-slate-800">
      <div class="max-w-7xl mx-auto">
        <div class="text-center max-w-2xl mx-auto mb-12">
          <span class="text-xs font-semibold uppercase tracking-wider text-sky-600 dark:text-sky-400">Portafolio Comercial</span>
          <h2 class="text-2xl sm:text-3xl font-bold text-slate-900 dark:text-white mt-2">Productos y Servicios</h2>
          <p class="text-sm text-slate-600 dark:text-slate-400 mt-2">
            Cuatro divisiones operativas diseñadas para pasajeros, empresas y logística regional.
          </p>
        </div>

        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-14">
          <?php foreach ($servicios as $s): ?>
            <article class="card-interactive rounded-xl overflow-hidden bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 flex flex-col">
              <div class="aspect-[16/10] w-full bg-slate-200 dark:bg-slate-900">
                <img src="<?= e($s['imagen']) ?>" alt="<?= e($s['alt']) ?>" width="900" height="562" loading="lazy" class="w-full h-full object-cover" />
              </div>
              <div class="p-5 flex-1 flex flex-col">
                <span class="num-tabular inline-block self-start px-2.5 py-0.5 text-[11px] font-semibold rounded bg-sky-100 dark:bg-sky-900 text-sky-800 dark:text-sky-200 mb-2">
                  <?= e($s['etiqueta']) ?>
                </span>
                <h3 class="text-base font-bold text-slate-900 dark:text-white mb-2"><?= e($s['nombre']) ?></h3>
                <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed flex-1 mb-4">
                  <?= e($s['descripcion']) ?>
                </p>
                <button type="button"
                        data-select-servicio="<?= e($s['nombre']) ?>"
                        class="btn-elegir-servicio btn-tactile w-full py-2.5 px-3 rounded-lg bg-slate-900 dark:bg-sky-600 hover:bg-sky-600 dark:hover:bg-sky-500 text-white text-xs font-semibold">
                  Cotizar este servicio
                </button>
              </div>
            </article>
          <?php endforeach; ?>
        </div>

        <div class="flex flex-wrap items-end justify-between gap-4 mb-5">
          <div>
            <h3 class="text-xl font-bold text-slate-900 dark:text-white">Rutas Activas Sincronizadas con MySQL</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Consulta horarios, tarifas y disponibilidad actual en tiempo real.</p>
          </div>
          <label class="sr-only" for="filtroRuta">Filtrar rutas por ciudad o código</label>
          <input id="filtroRuta" type="search" placeholder="Filtrar por ciudad o código..."
                 class="px-4 py-2 text-sm rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-900 dark:text-white" />
        </div>

        <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-950">
          <table class="w-full text-left border-collapse text-sm">
            <thead class="bg-slate-900 dark:bg-slate-800 text-white">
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

    <!-- 6. COTIZADOR CON ENVÍO REAL POR CORREO SMTP + MYSQL -->
    <section id="cotizador" class="py-16 lg:py-20 px-4 sm:px-6 max-w-7xl mx-auto">
      <div class="grid lg:grid-cols-12 gap-8 items-start">
        <div class="lg:col-span-5">
          <span class="text-xs font-semibold uppercase tracking-wider text-sky-600 dark:text-sky-400">Cotización Instantánea</span>
          <h2 class="text-2xl sm:text-3xl font-bold text-slate-900 dark:text-white mt-2 mb-4">
            Calcula tu servicio y recibe tu cotización oficial por correo
          </h2>
          <p class="text-sm text-slate-600 dark:text-slate-300 leading-relaxed mb-6">
            Cada solicitud se almacena en MySQL con folio único y se envía automáticamente en formato HTML mediante SMTP al correo indicado. Grupos de 5 o más boletos o guías obtienen 8% de descuento corporativo automático.
          </p>

          <div class="p-6 rounded-xl bg-slate-900 text-white border border-slate-800">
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
          <h3 class="text-lg font-bold text-slate-900 dark:text-white mb-5">Datos de Cotización</h3>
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
                      class="btn-tactile w-full py-3 bg-sky-600 hover:bg-sky-700 text-white font-semibold rounded-lg text-sm">
                Generar Cotización y Enviar por Correo
              </button>
            </div>
          </form>
          <div id="msgCotizador" role="status" aria-live="polite" class="mt-4 text-sm hidden p-4 rounded-lg border"></div>
        </div>
      </div>
    </section>

    <!-- 7. CONTACTO, TERMINALES Y MAPAS DE SUCURSALES (MYSQL) -->
    <section id="contacto" class="py-16 lg:py-20 px-4 sm:px-6 bg-slate-900 dark:bg-slate-950 text-white border-t border-slate-800">
      <div class="max-w-7xl mx-auto grid lg:grid-cols-12 gap-10">
        <div class="lg:col-span-7 space-y-6">
          <div>
            <span class="text-xs font-semibold uppercase tracking-wider text-sky-400">Red de Atención</span>
            <h2 class="text-2xl sm:text-3xl font-bold mt-2">Contacto, Terminales y Sucursales</h2>
          </div>

          <div class="grid sm:grid-cols-2 gap-4">
            <?php foreach ($terminales as $t): ?>
              <div class="p-4 rounded-xl bg-slate-800 border border-slate-700">
                <p class="font-semibold text-sky-400 text-sm"><?= e($t['nombre']) ?></p>
                <p class="text-xs text-slate-300 mt-1"><?= e($t['direccion']) ?>, <?= e($t['ciudad']) ?>, <?= e($t['estado']) ?></p>
                <p class="num-tabular text-xs text-slate-400 mt-2">Tel: <?= e($t['telefono']) ?> • <?= e($t['horario']) ?></p>
              </div>
            <?php endforeach; ?>
          </div>

          <?php if (!empty($sucursales)): ?>
            <div class="p-4 rounded-xl bg-slate-800 border border-slate-700">
              <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                <p class="text-xs font-semibold uppercase text-sky-400">Ubicación de Sucursales</p>
                <div class="flex flex-wrap gap-2">
                  <?php foreach ($sucursales as $idx => $suc): ?>
                    <button type="button"
                            data-map-url="<?= e($suc['mapa_url']) ?>"
                            class="btn-mapa btn-tactile px-3 py-1 rounded text-xs font-medium <?= $idx === 0 ? 'bg-sky-600 text-white' : 'bg-slate-900 text-slate-300 border border-slate-700' ?>">
                      <?= e($suc['nombre']) ?>
                    </button>
                  <?php endforeach; ?>
                </div>
              </div>
              <iframe id="mapaSucursal"
                      src="<?= e($sucursales[0]['mapa_url']) ?>"
                      title="Mapa de sucursal Rutas del Pacífico"
                      loading="lazy"
                      class="w-full h-56 rounded-lg border border-slate-700 bg-slate-900"></iframe>
            </div>
          <?php endif; ?>
        </div>

        <div class="lg:col-span-5 bg-slate-800 p-6 sm:p-8 rounded-xl border border-slate-700 self-start">
          <h3 class="text-lg font-bold mb-1">Envíanos un Mensaje</h3>
          <p class="text-xs text-slate-400 mb-5">Tu solicitud se registra directamente en la base de datos MySQL.</p>
          <form id="formContacto" class="space-y-4">
            <div>
              <label for="conNombre" class="block text-xs text-slate-300 mb-1">Nombre completo</label>
              <input id="conNombre" type="text" name="nombre" required
                     class="w-full px-3 py-2 text-sm rounded-lg bg-slate-900 border border-slate-700 text-white" />
            </div>
            <div>
              <label for="conCorreo" class="block text-xs text-slate-300 mb-1">Correo electrónico</label>
              <input id="conCorreo" type="email" name="correo" required
                     class="w-full px-3 py-2 text-sm rounded-lg bg-slate-900 border border-slate-700 text-white" />
            </div>
            <div class="grid sm:grid-cols-2 gap-3">
              <div>
                <label for="conTel" class="block text-xs text-slate-300 mb-1">Teléfono</label>
                <input id="conTel" type="tel" name="telefono" placeholder="669-000-0000"
                       class="w-full px-3 py-2 text-sm rounded-lg bg-slate-900 border border-slate-700 text-white" />
              </div>
              <div>
                <label for="conSucursal" class="block text-xs text-slate-300 mb-1">Sucursal</label>
                <select id="conSucursal" name="sucursal_id" class="w-full px-3 py-2 text-sm rounded-lg bg-slate-900 border border-slate-700 text-white">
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
                        class="w-full px-3 py-2 text-sm rounded-lg bg-slate-900 border border-slate-700 text-white"></textarea>
            </div>
            <button type="submit"
                    class="btn-tactile w-full py-2.5 bg-sky-500 hover:bg-sky-400 text-slate-950 font-semibold rounded-lg text-sm">
              Enviar Mensaje
            </button>
          </form>
          <div id="msgContacto" role="status" aria-live="polite" class="mt-4 text-sm hidden p-3 rounded-lg"></div>
        </div>
      </div>
    </section>
  </main>

  <!-- FOOTER -->
  <footer class="bg-slate-950 text-slate-400 text-xs py-6 px-4 text-center border-t border-slate-800">
    Rutas del Pacífico S.A. de C.V. • Plataforma Comercial en Docker (Apache/PHP 8.2, Python 3, MySQL 8.2, phpMyAdmin, SFTP y ProFTPD) — FIMaz UAS
  </footer>

  <!-- WIDGET FLOTANTE DE CHAT EN VIVO (MYSQL: chat_mensajes) -->
  <div class="fixed bottom-4 right-4 z-50 flex flex-col items-end pointer-events-none">
    <div id="chatPanel" role="dialog" aria-label="Chat de Ventas y Soporte" data-open="false"
         class="chat-popover mb-3 w-[calc(100vw-2rem)] sm:w-96 rounded-xl overflow-hidden bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 shadow-2xl">
      <div class="bg-slate-900 dark:bg-slate-950 text-white px-4 py-3 flex items-center justify-between border-b border-slate-800">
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

  <script src="assets/app.js"></script>
</body>
</html>
