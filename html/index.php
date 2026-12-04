<?php
declare(strict_types=1);
require_once __DIR__ . '/config/db.php';

function e(string $v): string {
    return htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$rutas = [];
$terminales = [];
$miembros = [];
$chats = [];
$dbError = '';

try {
    $pdo = getDb();
    $rutas = $pdo->query('SELECT * FROM rutas WHERE activa = 1 ORDER BY id ASC')->fetchAll();
    $terminales = $pdo->query('SELECT * FROM terminales ORDER BY id ASC')->fetchAll();
    $miembros = $pdo->query('SELECT * FROM miembros WHERE activo = 1 ORDER BY id ASC')->fetchAll();
    $chats = $pdo->query('SELECT * FROM consultas_chat ORDER BY id DESC LIMIT 10')->fetchAll();
} catch (Throwable $ex) {
    $dbError = $ex->getMessage();
}
?>
<!DOCTYPE html>
<html lang="es" class="scroll-smooth">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Rutas del Pacífico | Transporte Regional y Logística</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
  <style>body { font-family: 'Poppins', sans-serif; }</style>
</head>
<body class="bg-slate-50 text-slate-800">

  <!-- Barra de navegación -->
  <header class="sticky top-0 z-50 bg-slate-900 text-white border-b border-slate-800">
    <div class="max-w-6xl mx-auto px-4 py-3 flex flex-wrap items-center justify-between gap-4">
      <a href="#inicio" class="flex items-center gap-3">
        <svg class="w-10 h-10 text-sky-400 shrink-0" viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg" aria-label="Logotipo Rutas del Pacífico">
          <rect width="48" height="48" rx="10" fill="#0EA5E9" fill-opacity="0.15" stroke="#38BDF8" stroke-width="2"/>
          <path d="M10 31C15 24 21 22 27 25C31 27 35 25 38 19" stroke="#38BDF8" stroke-width="3" stroke-linecap="round"/>
          <circle cx="14" cy="31" r="3" fill="#FFFFFF"/>
          <circle cx="36" cy="19" r="3" fill="#38BDF8"/>
        </svg>
        <div>
          <span class="block text-lg font-bold tracking-tight text-sky-400 leading-none">Rutas del <span class="text-white">Pacífico</span></span>
          <span class="block text-[11px] text-slate-400 mt-0.5">Puntualidad y seguridad en cada kilómetro</span>
        </div>
      </a>
      <nav class="flex flex-wrap gap-4 text-sm font-medium text-slate-300">
        <a href="#inicio" class="hover:text-sky-400 transition">Inicio</a>
        <a href="#acerca" class="hover:text-sky-400 transition">Acerca de</a>
        <a href="#organigrama" class="hover:text-sky-400 transition">Organigrama</a>
        <a href="#identidad" class="hover:text-sky-400 transition">Misión, Visión y Valores</a>
        <a href="#rutas" class="hover:text-sky-400 transition">Servicios y Rutas</a>
        <a href="#chat" class="hover:text-sky-400 transition">Chat</a>
        <a href="#contacto" class="hover:text-sky-400 transition">Contacto</a>
      </nav>
    </div>
  </header>

  <?php if ($dbError !== ''): ?>
    <div class="bg-red-600 text-white text-sm px-4 py-2 text-center">
      Error de conexión a MySQL: <?= e($dbError) ?>
    </div>
  <?php endif; ?>

  <!-- 1. INICIO -->
  <section id="inicio" class="bg-slate-900 text-white py-20 px-4">
    <div class="max-w-6xl mx-auto">
      <div class="max-w-[680px]">
        <span class="inline-block px-3 py-1 text-xs font-semibold uppercase tracking-wider bg-sky-500/20 text-sky-300 rounded-full mb-4">
          Corredor Noroeste y Occidente • Sinaloa & Jalisco
        </span>
        <h1 class="text-4xl md:text-5xl font-bold leading-tight mb-5">
          Conectamos el Pacífico mexicano con puntualidad y seguridad
        </h1>
        <p class="text-slate-300 text-base md:text-lg mb-8">
          Servicio de autotransporte ejecutivo, primera clase y logística regional entre Mazatlán, Culiacán, Los Mochis, Tepic y Guadalajara.
        </p>
        <div class="flex flex-wrap gap-4">
          <a href="#rutas" class="px-6 py-3 bg-sky-500 hover:bg-sky-400 text-slate-950 font-semibold rounded-lg transition">
            Consultar Rutas y Reservar
          </a>
          <a href="#contacto" class="px-6 py-3 bg-slate-800 hover:bg-slate-700 text-white font-semibold rounded-lg border border-slate-700 transition">
            Atención a Clientes
          </a>
        </div>
      </div>
    </div>
  </section>

  <!-- 2. ACERCA DE -->
  <section id="acerca" class="py-16 px-4 max-w-6xl mx-auto">
    <div class="grid md:grid-cols-2 gap-10 items-center">
      <div>
        <h2 class="text-2xl md:text-3xl font-bold text-slate-900 mb-4">Acerca de Rutas del Pacífico</h2>
        <p class="text-slate-600 mb-4 leading-relaxed">
          Fundada en Mazatlán, Sinaloa, <strong>Rutas del Pacífico</strong> opera una red moderna de transporte terrestre diseñada para conectar los principales polos comerciales, académicos y turísticos del corredor del Pacífico mexicano.
        </p>
        <p class="text-slate-600 leading-relaxed">
          Nuestra flota cuenta con monitoreo satelital GPS en tiempo real, unidades climatizadas de bajas emisiones, conectividad Wi-Fi a bordo y terminales propias con atención digital integrada.
        </p>
      </div>
      <div class="grid grid-cols-2 gap-4">
        <div class="bg-white p-6 rounded-xl border border-slate-200">
          <p class="text-3xl font-bold text-sky-600">+45</p>
          <p class="text-sm text-slate-600 mt-1">Unidades ejecutivas y de turismo</p>
        </div>
        <div class="bg-white p-6 rounded-xl border border-slate-200">
          <p class="text-3xl font-bold text-sky-600">98.4%</p>
          <p class="text-sm text-slate-600 mt-1">Índice de salidas puntuales</p>
        </div>
        <div class="bg-white p-6 rounded-xl border border-slate-200">
          <p class="text-3xl font-bold text-sky-600">4</p>
          <p class="text-sm text-slate-600 mt-1">Terminales regionales estratégicas</p>
        </div>
        <div class="bg-white p-6 rounded-xl border border-slate-200">
          <p class="text-3xl font-bold text-sky-600">24/7</p>
          <p class="text-sm text-slate-600 mt-1">Centro de control y rastreo</p>
        </div>
      </div>
    </div>
  </section>

  <!-- 2.5 ORGANIGRAMA (MYSQL: miembros) -->
  <section id="organigrama" class="py-16 px-4 bg-slate-100 border-t border-slate-200">
    <div class="max-w-6xl mx-auto">
      <h2 class="text-2xl md:text-3xl font-bold text-slate-900 mb-2 text-center">Organigrama Institucional</h2>
      <p class="text-sm text-slate-600 text-center mb-10">Estructura directiva y operativa cargada dinámicamente desde MySQL.</p>
      <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
        <?php foreach ($miembros as $m): ?>
          <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm">
            <span class="inline-block px-2.5 py-0.5 text-xs font-semibold rounded-full bg-sky-100 text-sky-800 mb-3">
              <?= e($m['departamento']) ?>
            </span>
            <h3 class="text-base font-bold text-slate-900"><?= e($m['nombre']) ?></h3>
            <p class="text-sm text-sky-700 font-medium mt-0.5"><?= e($m['puesto']) ?></p>
            <p class="text-xs text-slate-500 mt-2"><?= e($m['correo']) ?></p>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- 3. MISIÓN, VISIÓN Y VALORES -->
  <section id="identidad" class="py-16 px-4 bg-white border-y border-slate-200">
    <div class="max-w-6xl mx-auto">
      <h2 class="text-2xl md:text-3xl font-bold text-slate-900 mb-8 text-center">Identidad Corporativa</h2>
      <div class="grid md:grid-cols-3 gap-6">
        <div class="p-6 rounded-xl bg-slate-50 border border-slate-200">
          <h3 class="text-lg font-bold text-sky-700 mb-3">Misión</h3>
          <p class="text-sm text-slate-600 leading-relaxed">
            Brindar soluciones de transporte terrestre seguro, puntual y confortable en la región del Pacífico mexicano, impulsando la movilidad de personas y mercancías mediante tecnología operativa de vanguardia.
          </p>
        </div>
        <div class="p-6 rounded-xl bg-slate-50 border border-slate-200">
          <h3 class="text-lg font-bold text-sky-700 mb-3">Visión</h3>
          <p class="text-sm text-slate-600 leading-relaxed">
            Consolidarnos como la línea de transporte regional líder del noroeste y occidente de México, reconocida por su excelencia en servicio al pasajero, innovación digital y compromiso ambiental.
          </p>
        </div>
        <div class="p-6 rounded-xl bg-slate-50 border border-slate-200">
          <h3 class="text-lg font-bold text-sky-700 mb-3">Valores</h3>
          <ul class="text-sm text-slate-600 space-y-2">
            <li><strong>Seguridad:</strong> Protocolos estrictos de mantenimiento y conducción.</li>
            <li><strong>Puntualidad:</strong> Respeto absoluto al tiempo de cada pasajero.</li>
            <li><strong>Transparencia:</strong> Tarifas claras sin cargos ocultos.</li>
            <li><strong>Sostenibilidad:</strong> Renovación continua hacia motores eficientes.</li>
          </ul>
        </div>
      </div>
    </div>
  </section>

  <!-- 4. RUTAS Y RESERVACIONES (MYSQL) -->
  <section id="rutas" class="py-16 px-4 max-w-6xl mx-auto">
    <div class="flex flex-wrap items-end justify-between gap-4 mb-8">
      <div>
        <h2 class="text-2xl md:text-3xl font-bold text-slate-900">Rutas Activas y Reservación en Línea</h2>
        <p class="text-sm text-slate-600 mt-1">Disponibilidad sincronizada en tiempo real con MySQL.</p>
      </div>
      <input id="filtroRuta" type="text" placeholder="Filtrar por ciudad o código..." class="px-4 py-2 text-sm border border-slate-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-sky-500" />
    </div>

    <div class="overflow-x-auto bg-white rounded-xl border border-slate-200 mb-10">
      <table class="w-full text-left border-collapse text-sm">
        <thead class="bg-slate-900 text-white">
          <tr>
            <th class="py-3 px-4">Código</th>
            <th class="py-3 px-4">Origen → Destino</th>
            <th class="py-3 px-4">Servicio</th>
            <th class="py-3 px-4">Salidas</th>
            <th class="py-3 px-4">Duración</th>
            <th class="py-3 px-4">Tarifa</th>
            <th class="py-3 px-4">Disponibles</th>
          </tr>
        </thead>
        <tbody id="tablaRutas" class="divide-y divide-slate-200">
          <?php foreach ($rutas as $r): ?>
            <tr class="hover:bg-slate-50 fila-ruta">
              <td class="py-3 px-4 font-semibold text-sky-700"><?= e($r['codigo']) ?></td>
              <td class="py-3 px-4 font-medium"><?= e($r['origen']) ?> → <?= e($r['destino']) ?></td>
              <td class="py-3 px-4"><span class="px-2 py-1 text-xs rounded bg-slate-100 border border-slate-200"><?= e($r['categoria']) ?></span></td>
              <td class="py-3 px-4 text-slate-600"><?= e($r['horarios']) ?></td>
              <td class="py-3 px-4 text-slate-600"><?= e($r['duracion']) ?></td>
              <td class="py-3 px-4 font-semibold">$<?= number_format((float)$r['tarifa_mxn'], 2) ?> MXN</td>
              <td class="py-3 px-4" id="disp-<?= (int)$r['id'] ?>"><?= (int)$r['asientos_disponibles'] ?> asientos</td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <!-- Formulario de Reservación -->
    <div class="bg-white p-6 md:p-8 rounded-xl border border-slate-200 max-w-2xl mx-auto">
      <h3 class="text-xl font-bold text-slate-900 mb-4">Reservar Boleto</h3>
      <form id="formReserva" class="grid sm:grid-cols-2 gap-4">
        <div class="sm:col-span-2">
          <label class="block text-xs font-semibold text-slate-700 mb-1">Selecciona la Ruta</label>
          <select name="ruta_id" required class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg bg-white">
            <?php foreach ($rutas as $r): ?>
              <option value="<?= (int)$r['id'] ?>"><?= e($r['codigo']) ?> — <?= e($r['origen']) ?> a <?= e($r['destino']) ?> ($<?= number_format((float)$r['tarifa_mxn'], 2) ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Nombre completo</label>
          <input type="text" name="nombre" required placeholder="Ej. Alexis Chicuate" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg" />
        </div>
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Correo electrónico</label>
          <input type="email" name="correo" required placeholder="correo@ejemplo.com" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg" />
        </div>
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Fecha de viaje</label>
          <input type="date" name="fecha" required value="<?= date('Y-m-d', strtotime('+1 day')) ?>" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg" />
        </div>
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Pasajeros</label>
          <input type="number" name="pasajeros" min="1" max="10" value="1" required class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg" />
        </div>
        <div class="sm:col-span-2">
          <button type="submit" class="w-full py-2.5 bg-sky-600 hover:bg-sky-500 text-white font-semibold rounded-lg text-sm transition">
            Confirmar Reservación
          </button>
        </div>
      </form>
      <div id="msgReserva" class="mt-4 text-sm hidden p-3 rounded-lg"></div>
    </div>
  </section>

  <!-- 4.5 ÁREA DE CHAT EN LÍNEA (MYSQL: consultas_chat) -->
  <section id="chat" class="py-16 px-4 bg-white border-t border-slate-200">
    <div class="max-w-4xl mx-auto">
      <h2 class="text-2xl md:text-3xl font-bold text-slate-900 mb-2 text-center">Área de Chat y Atención en Línea</h2>
      <p class="text-sm text-slate-600 text-center mb-8">Envía tu consulta en tiempo real; cada mensaje se almacena en la tabla <code>consultas_chat</code> de MySQL.</p>

      <div class="bg-slate-50 border border-slate-200 rounded-xl p-5 mb-6 max-h-72 overflow-y-auto space-y-3" id="chatHistorial">
        <?php if (empty($chats)): ?>
          <p class="text-xs text-slate-500 text-center py-4" id="chatVacio">Aún no hay mensajes. ¡Escribe tu primera consulta!</p>
        <?php else: ?>
          <?php foreach (array_reverse($chats) as $c): ?>
            <div class="bg-white p-3 rounded-lg border border-slate-200 text-sm">
              <div class="flex items-center justify-between text-xs text-slate-500 mb-1">
                <strong class="text-slate-800"><?= e($c['nombre_usuario']) ?></strong>
                <span class="px-2 py-0.5 bg-sky-50 text-sky-700 rounded"><?= e($c['tema']) ?></span>
              </div>
              <p class="text-slate-700"><?= e($c['mensaje']) ?></p>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <form id="formChat" class="grid sm:grid-cols-3 gap-3 bg-slate-50 p-5 rounded-xl border border-slate-200">
        <input type="text" name="nombre_usuario" required placeholder="Tu nombre" class="px-3 py-2 text-sm border border-slate-300 rounded-lg bg-white" />
        <select name="tema" class="px-3 py-2 text-sm border border-slate-300 rounded-lg bg-white">
          <option value="Rutas y Horarios">Rutas y Horarios</option>
          <option value="Boletos y Tarifas">Boletos y Tarifas</option>
          <option value="Equipaje y Paquetería">Equipaje y Paquetería</option>
          <option value="Soporte General">Soporte General</option>
        </select>
        <button type="submit" class="py-2 px-4 bg-sky-600 hover:bg-sky-500 text-white font-semibold rounded-lg text-sm transition">
          Enviar al Chat
        </button>
        <input type="text" name="mensaje" required placeholder="Escribe tu mensaje o pregunta aquí..." class="sm:col-span-3 px-3 py-2 text-sm border border-slate-300 rounded-lg bg-white" />
      </form>
      <div id="msgChat" class="mt-3 text-sm hidden p-3 rounded-lg"></div>
    </div>
  </section>

  <!-- 5. CONTACTO Y TERMINALES -->
  <section id="contacto" class="py-16 px-4 bg-slate-900 text-white">
    <div class="max-w-6xl mx-auto grid md:grid-cols-2 gap-10">
      <div>
        <h2 class="text-2xl md:text-3xl font-bold mb-4">Contacto y Terminales</h2>
        <p class="text-slate-300 text-sm mb-6">Visítanos en cualquiera de nuestras centrales o envíanos tu consulta directa.</p>
        <div class="space-y-4">
          <?php foreach ($terminales as $t): ?>
            <div class="p-4 rounded-lg bg-slate-800 border border-slate-700">
              <p class="font-semibold text-sky-400 text-sm"><?= e($t['nombre']) ?></p>
              <p class="text-xs text-slate-300 mt-1"><?= e($t['direccion']) ?>, <?= e($t['ciudad']) ?>, <?= e($t['estado']) ?></p>
              <p class="text-xs text-slate-400 mt-1">Tel: <?= e($t['telefono']) ?> • Horario: <?= e($t['horario']) ?></p>
            </div>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="bg-slate-800 p-6 rounded-xl border border-slate-700">
        <h3 class="text-lg font-bold mb-4">Envíanos un Mensaje</h3>
        <form id="formContacto" class="space-y-4">
          <div>
            <label class="block text-xs text-slate-300 mb-1">Nombre</label>
            <input type="text" name="nombre" required class="w-full px-3 py-2 text-sm rounded-lg bg-slate-900 border border-slate-700 text-white" />
          </div>
          <div>
            <label class="block text-xs text-slate-300 mb-1">Correo electrónico</label>
            <input type="email" name="correo" required class="w-full px-3 py-2 text-sm rounded-lg bg-slate-900 border border-slate-700 text-white" />
          </div>
          <div>
            <label class="block text-xs text-slate-300 mb-1">Asunto</label>
            <input type="text" name="asunto" placeholder="Cotización grupal, equipaje, facturación..." class="w-full px-3 py-2 text-sm rounded-lg bg-slate-900 border border-slate-700 text-white" />
          </div>
          <div>
            <label class="block text-xs text-slate-300 mb-1">Mensaje</label>
            <textarea name="mensaje" rows="3" required class="w-full px-3 py-2 text-sm rounded-lg bg-slate-900 border border-slate-700 text-white"></textarea>
          </div>
          <button type="submit" class="w-full py-2.5 bg-sky-500 hover:bg-sky-400 text-slate-950 font-semibold rounded-lg text-sm transition">
            Enviar Mensaje
          </button>
        </form>
        <div id="msgContacto" class="mt-4 text-sm hidden p-3 rounded-lg"></div>
      </div>
    </div>
  </section>

  <footer class="bg-slate-950 text-slate-400 text-xs py-6 px-4 text-center border-t border-slate-800">
    Rutas del Pacífico S.A. de C.V. • Desplegado en Docker (Apache/PHP 8.2 + MySQL 8.2 + phpMyAdmin + SFTP) — FIMaz UAS
  </footer>

  <script>
    // Filtro instantáneo de rutas
    document.getElementById('filtroRuta').addEventListener('input', function () {
      const q = this.value.toLowerCase();
      document.querySelectorAll('.fila-ruta').forEach(tr => {
        tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none';
      });
    });

    // Reservación vía API
    document.getElementById('formReserva').addEventListener('submit', async function (e) {
      e.preventDefault();
      const data = Object.fromEntries(new FormData(this));
      data.action = 'reservar';
      const box = document.getElementById('msgReserva');
      const res = await fetch('api.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(data) });
      const json = await res.json();
      box.classList.remove('hidden', 'bg-emerald-100', 'text-emerald-800', 'bg-red-100', 'text-red-800');
      if (json.ok) {
        box.classList.add('bg-emerald-100', 'text-emerald-800');
        box.textContent = `Reservación confirmada. Folio: ${json.folio} | Ruta: ${json.ruta} | Total: $${json.total} MXN`;
        this.reset();
      } else {
        box.classList.add('bg-red-100', 'text-red-800');
        box.textContent = json.error;
      }
    });

    // Contacto vía API
    document.getElementById('formContacto').addEventListener('submit', async function (e) {
      e.preventDefault();
      const data = Object.fromEntries(new FormData(this));
      data.action = 'contacto';
      const box = document.getElementById('msgContacto');
      const res = await fetch('api.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(data) });
      const json = await res.json();
      box.classList.remove('hidden', 'bg-emerald-900', 'text-emerald-200', 'bg-red-900', 'text-red-200');
      if (json.ok) {
        box.classList.add('bg-emerald-900', 'text-emerald-200');
        box.textContent = json.mensaje;
        this.reset();
      } else {
        box.classList.add('bg-red-900', 'text-red-200');
        box.textContent = json.error;
      }
    });

    // Chat en línea vía API (guarda en consultas_chat)
    document.getElementById('formChat').addEventListener('submit', async function (e) {
      e.preventDefault();
      const data = Object.fromEntries(new FormData(this));
      data.action = 'chat';
      const box = document.getElementById('msgChat');
      const res = await fetch('api.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(data) });
      const json = await res.json();
      box.classList.remove('hidden', 'bg-emerald-100', 'text-emerald-800', 'bg-red-100', 'text-red-800');
      if (json.ok) {
        const vacio = document.getElementById('chatVacio');
        if (vacio) vacio.remove();
        const hist = document.getElementById('chatHistorial');
        const item = document.createElement('div');
        item.className = 'bg-white p-3 rounded-lg border border-slate-200 text-sm';
        item.innerHTML = `<div class="flex items-center justify-between text-xs text-slate-500 mb-1"><strong class="text-slate-800"></strong><span class="px-2 py-0.5 bg-sky-50 text-sky-700 rounded"></span></div><p class="text-slate-700"></p>`;
        item.querySelector('strong').textContent = json.usuario;
        item.querySelector('span').textContent = json.tema;
        item.querySelector('p').textContent = json.mensaje;
        hist.appendChild(item);
        hist.scrollTop = hist.scrollHeight;
        box.classList.add('bg-emerald-100', 'text-emerald-800');
        box.textContent = json.respuesta;
        this.reset();
      } else {
        box.classList.add('bg-red-100', 'text-red-800');
        box.textContent = json.error;
      }
    });
  </script>
</body>
</html>
