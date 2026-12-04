<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/lib/SmtpMailer.php';

function jsonOut(array $data, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function loadMailConfig(): array
{
    $real = __DIR__ . '/config/mail.php';
    if (is_file($real)) {
        return require $real;
    }
    return require __DIR__ . '/config/mail.example.php';
}

function ensureCommercialTables(PDO $pdo): void
{
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS cotizaciones (
          id INT NOT NULL AUTO_INCREMENT,
          folio VARCHAR(28) NOT NULL,
          tipo_servicio VARCHAR(80) NOT NULL,
          ruta_id INT NULL,
          cliente_nombre VARCHAR(120) NOT NULL,
          cliente_correo VARCHAR(120) NOT NULL,
          cliente_telefono VARCHAR(30) DEFAULT NULL,
          fecha_servicio DATE NOT NULL,
          cantidad INT NOT NULL DEFAULT 1,
          monto_estimado_mxn DECIMAL(10,2) NOT NULL,
          notas TEXT DEFAULT NULL,
          correo_enviado TINYINT(1) NOT NULL DEFAULT 0,
          estado ENUM('pendiente','enviada','confirmada') NOT NULL DEFAULT 'pendiente',
          creado_en TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (id),
          UNIQUE KEY uq_cotizacion_folio (folio),
          KEY idx_cotizacion_ruta (ruta_id),
          KEY idx_cotizacion_fecha (creado_en)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS chat_mensajes (
          id INT NOT NULL AUTO_INCREMENT,
          sesion_id VARCHAR(64) NOT NULL,
          remitente ENUM('cliente','bot','asesor') NOT NULL,
          nombre_usuario VARCHAR(100) NOT NULL,
          categoria VARCHAR(60) NOT NULL DEFAULT 'General',
          mensaje TEXT NOT NULL,
          requiere_asesor TINYINT(1) NOT NULL DEFAULT 0,
          creado_en TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (id),
          KEY idx_chat_sesion_fecha (sesion_id, creado_en),
          KEY idx_chat_asesor (requiere_asesor, creado_en)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS flota (
          id INT NOT NULL AUTO_INCREMENT,
          codigo_unidad VARCHAR(24) NOT NULL,
          modelo VARCHAR(100) NOT NULL,
          tipo_servicio VARCHAR(80) NOT NULL,
          capacidad_pasajeros INT NOT NULL DEFAULT 0,
          capacidad_carga_kg INT NOT NULL DEFAULT 0,
          motor VARCHAR(90) NOT NULL,
          amenidades VARCHAR(255) NOT NULL,
          imagen_url TEXT NOT NULL,
          gps_estado ENUM('En ruta','En terminal','Disponible') NOT NULL DEFAULT 'En ruta',
          ruta_actual VARCHAR(120) NOT NULL,
          activo TINYINT(1) NOT NULL DEFAULT 1,
          PRIMARY KEY (id),
          UNIQUE KEY uq_flota_codigo (codigo_unidad)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $countFlota = (int)$pdo->query('SELECT COUNT(*) FROM flota')->fetchColumn();
    if ($countFlota === 0) {
        $pdo->exec("
            INSERT IGNORE INTO flota
              (codigo_unidad, modelo, tipo_servicio, capacidad_pasajeros, capacidad_carga_kg, motor, amenidades, imagen_url, gps_estado, ruta_actual, activo)
            VALUES
              ('UNI-801','Irizar i8 Integral Ejecutivo','Transporte Ejecutivo',42,1800,'Scania Euro VI 450 HP','Wi-Fi satelital, conectores USB-C, asientos ergonómicos 135°, climatización dual, sanitario y GPS 24/7','https://images.unsplash.com/photo-1544620347-c4fd4a3d5957?auto=format&fit=crop&w=1200&q=85','En ruta','RP-101 · Mazatlán → Culiacán',1),
              ('UNI-902','Volvo 9800 DD Primera Clase','Primera Clase',36,2200,'Volvo D13K 500 HP','Cabina silenciosa 2+1, pantallas individuales HD, reposapiernas, cafetería a bordo y telemetría activa','https://images.unsplash.com/photo-1570125909232-eb263c188f7e?auto=format&fit=crop&w=1200&q=85','En ruta','RP-105 · Mazatlán → Guadalajara',1),
              ('CAR-405','Freightliner Cascadia & Sprinter Logística','Paquetería y Logística',2,14500,'Detroit DD15 475 HP','Caja seca sellada, sensores térmicos, escaneo de guías por código QR y rastreo satelital continuo','https://images.unsplash.com/photo-1601584115197-04ecc0da31d7?auto=format&fit=crop&w=1200&q=85','En ruta','Corredor Los Mochis → Guadalajara',1),
              ('TUR-710','Marcopolo Paradiso 1350 Charter','Renta de Unidades',46,2600,'Mercedes-Benz OM 460 LA','Micrófono para guía, doble pantalla panorámica, bodegas amplias, seguro de viajero y operador certificado','https://images.unsplash.com/photo-1557223562-6c77ef16210f?auto=format&fit=crop&w=1200&q=85','Disponible','Base Mazatlán · Servicio Privado',1)
        ");
    }
}

function calculateQuoteWithPython(float $unitPrice, int $quantity): array
{
    $script = __DIR__ . '/scripts/quote_summary.py';
    if (is_file($script) && function_exists('proc_open')) {
        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];
        $proc = @proc_open(['python3', $script], $descriptors, $pipes);
        if (is_resource($proc)) {
            fwrite($pipes[0], json_encode(['unit_price' => $unitPrice, 'quantity' => $quantity]));
            fclose($pipes[0]);
            $stdout = stream_get_contents($pipes[1]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            $exit = proc_close($proc);
            if ($exit === 0 && is_string($stdout)) {
                $decoded = json_decode($stdout, true);
                if (is_array($decoded) && isset($decoded['total_mxn'])) {
                    return $decoded;
                }
            }
        }
    }

    // Respaldo nativo en PHP si python3 no está disponible
    $subtotal = round($unitPrice * $quantity, 2);
    $rate     = $quantity >= 5 ? 0.08 : 0.0;
    $discount = round($subtotal * $rate, 2);
    $taxable  = round($subtotal - $discount, 2);
    $iva      = round($taxable * 0.16, 2);
    $total    = round($taxable + $iva, 2);

    return [
        'engine'        => 'php8.2',
        'quantity'      => $quantity,
        'subtotal_mxn'  => $subtotal,
        'discount_rate' => $rate,
        'discount_mxn'  => $discount,
        'iva_mxn'       => $iva,
        'total_mxn'     => $total,
    ];
}

function buildQuoteEmailHtml(array $q, array $summary, string $rutaLabel): string
{
    $folio   = htmlspecialchars($q['folio'], ENT_QUOTES, 'UTF-8');
    $nombre  = htmlspecialchars($q['cliente_nombre'], ENT_QUOTES, 'UTF-8');
    $serv    = htmlspecialchars($q['tipo_servicio'], ENT_QUOTES, 'UTF-8');
    $ruta    = htmlspecialchars($rutaLabel, ENT_QUOTES, 'UTF-8');
    $fecha   = htmlspecialchars($q['fecha_servicio'], ENT_QUOTES, 'UTF-8');
    $cant    = (int)$q['cantidad'];
    $sub     = number_format((float)$summary['subtotal_mxn'], 2);
    $desc    = number_format((float)$summary['discount_mxn'], 2);
    $iva     = number_format((float)$summary['iva_mxn'], 2);
    $total   = number_format((float)$summary['total_mxn'], 2);

    return <<<HTML
<!DOCTYPE html>
<html lang="es">
<head><meta charset="UTF-8"></head>
<body style="margin:0;padding:24px;background:#f8fafc;font-family:Arial,Helvetica,sans-serif;color:#0f172a;">
  <table width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;margin:0 auto;background:#ffffff;border:1px solid #e2e8f0;border-radius:10px;overflow:hidden;">
    <tr>
      <td style="background:#0f172a;padding:24px;color:#ffffff;">
        <div style="font-size:20px;font-weight:700;color:#38bdf8;">Rutas del Pacífico</div>
        <div style="font-size:12px;color:#cbd5e1;margin-top:4px;">Conectividad ejecutiva y logística de precisión en el corredor del Pacífico</div>
      </td>
    </tr>
    <tr>
      <td style="padding:24px;">
        <p style="margin:0 0 12px;font-size:15px;">Hola <strong>{$nombre}</strong>,</p>
        <p style="margin:0 0 18px;font-size:14px;color:#475569;line-height:1.6;">
          Gracias por solicitar una cotización con <strong>Rutas del Pacífico</strong>. A continuación encontrarás el desglose oficial registrado en nuestro sistema:
        </p>
        <table width="100%" cellpadding="8" cellspacing="0" style="border-collapse:collapse;font-size:13px;border:1px solid #e2e8f0;">
          <tr style="background:#f1f5f9;"><td><strong>Folio</strong></td><td><strong>{$folio}</strong></td></tr>
          <tr><td style="border-top:1px solid #e2e8f0;">Servicio</td><td style="border-top:1px solid #e2e8f0;">{$serv}</td></tr>
          <tr><td style="border-top:1px solid #e2e8f0;">Ruta / Cobertura</td><td style="border-top:1px solid #e2e8f0;">{$ruta}</td></tr>
          <tr><td style="border-top:1px solid #e2e8f0;">Fecha solicitada</td><td style="border-top:1px solid #e2e8f0;">{$fecha}</td></tr>
          <tr><td style="border-top:1px solid #e2e8f0;">Cantidad</td><td style="border-top:1px solid #e2e8f0;">{$cant}</td></tr>
          <tr><td style="border-top:1px solid #e2e8f0;">Subtotal</td><td style="border-top:1px solid #e2e8f0;">\${$sub} MXN</td></tr>
          <tr><td style="border-top:1px solid #e2e8f0;">Descuento empresarial</td><td style="border-top:1px solid #e2e8f0;">-\${$desc} MXN</td></tr>
          <tr><td style="border-top:1px solid #e2e8f0;">IVA (16%)</td><td style="border-top:1px solid #e2e8f0;">\${$iva} MXN</td></tr>
          <tr style="background:#0f172a;color:#ffffff;"><td><strong>Total estimado</strong></td><td><strong>\${$total} MXN</strong></td></tr>
        </table>
        <p style="margin:18px 0 0;font-size:12px;color:#64748b;">
          Un ejecutivo comercial se pondrá en contacto contigo para confirmar disponibilidad y facturación. Vigencia de cotización: 7 días naturales.
        </p>
      </td>
    </tr>
  </table>
</body>
</html>
HTML;
}

function generateBotReply(string $message, PDO $pdo): array
{
    $low = mb_strtolower($message, 'UTF-8');

    if (preg_match('/(asesor|humano|persona|agente|llamar|telefono|teléfono|ejecutivo)/u', $low)) {
        return [
            'categoria' => 'Asesor Comercial',
            'requiere_asesor' => 1,
            'respuesta' => 'He derivado tu conversación a un asesor comercial de Rutas del Pacífico. También puedes comunicarte directo a nuestra matriz en Mazatlán al 669-981-4400 (05:00 a 23:30 hrs).'
        ];
    }

    if (preg_match('/(tarifa|precio|costo|cuanto|cuánto|boleto|cotiz)/u', $low)) {
        $rows = $pdo->query('SELECT codigo, origen, destino, tarifa_mxn FROM rutas WHERE activa = 1 ORDER BY tarifa_mxn ASC LIMIT 3')->fetchAll();
        $ejemplos = array_map(fn($r) => "{$r['origen']}-{$r['destino']} (\$" . number_format((float)$r['tarifa_mxn'], 0) . ")", $rows);
        return [
            'categoria' => 'Tarifas y Boletos',
            'requiere_asesor' => 0,
            'respuesta' => 'Nuestras tarifas activas inician desde: ' . implode(', ', $ejemplos) . ' MXN. Grupos de 5 o más personas reciben 8% de descuento automático en la sección Cotizador.'
        ];
    }

    if (preg_match('/(horario|salida|hora|cuando|cuándo|ruta)/u', $low)) {
        return [
            'categoria' => 'Horarios y Rutas',
            'requiere_asesor' => 0,
            'respuesta' => 'Contamos con salidas diarias entre Mazatlán, Culiacán, Los Mochis, Tepic y Guadalajara desde las 06:30 hasta las 23:00 hrs. Puedes filtrar horarios exactos en la tabla de Productos y Servicios.'
        ];
    }

    if (preg_match('/(paquet|envio|envío|carga|logistica|logística)/u', $low)) {
        return [
            'categoria' => 'Paquetería y Logística',
            'requiere_asesor' => 0,
            'respuesta' => 'Nuestro servicio de Paquetería y Logística opera el mismo día en el corredor Sinaloa-Nayarit-Jalisco con tarifa base desde $280 MXN por guía y rastreo GPS 24/7.'
        ];
    }

    if (preg_match('/(renta|turismo|unidad|autobus|autobús|charter|grupo)/u', $low)) {
        return [
            'categoria' => 'Renta de Unidades',
            'requiere_asesor' => 0,
            'respuesta' => 'Ofrecemos renta privada de autobuses ejecutivos de 42 plazas con operador certificado, Wi-Fi y seguro de viajero desde $9,800 MXN por jornada. Solicita tu propuesta en el Cotizador.'
        ];
    }

    if (preg_match('/(equipaje|maleta|factura|cfdi)/u', $low)) {
        return [
            'categoria' => 'Equipaje y Facturación',
            'requiere_asesor' => 0,
            'respuesta' => 'Cada boleto incluye 25 kg de equipaje documentado y 10 kg en cabina. Emitimos factura CFDI 4.0 el mismo día proporcionando tu folio de cotización o reservación.'
        ];
    }

    return [
        'categoria' => 'Atención General',
        'requiere_asesor' => 0,
        'respuesta' => 'Gracias por escribir a Rutas del Pacífico. Puedo ayudarte con horarios, tarifas, paquetería, renta de unidades o equipaje. Si prefieres atención directa escribe "hablar con asesor".'
    ];
}

try {
    $pdo = getDb();
    ensureCommercialTables($pdo);

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $action = (string)($_GET['action'] ?? 'health');

        if ($action === 'health') {
            jsonOut([
                'ok' => true,
                'service' => 'Rutas del Pacífico API',
                'php_version' => PHP_VERSION,
                'python_script' => is_file(__DIR__ . '/scripts/quote_summary.py'),
                'database' => 'connected',
                'timestamp' => date('c'),
            ]);
        }

        if ($action === 'rutas') {
            $rutas = $pdo->query('SELECT * FROM rutas WHERE activa = 1 ORDER BY id ASC')->fetchAll();
            jsonOut(['ok' => true, 'data' => $rutas]);
        }

        if ($action === 'flota') {
            $flota = $pdo->query('SELECT * FROM flota WHERE activo = 1 ORDER BY id ASC')->fetchAll();
            jsonOut(['ok' => true, 'data' => $flota]);
        }

        if ($action === 'mail_status') {
            $mailer = new SmtpMailer(loadMailConfig());
            jsonOut([
                'ok' => true,
                'smtp_configured' => $mailer->isConfigured(),
                'config_file_exists' => is_file(__DIR__ . '/config/mail.php'),
            ]);
        }

        if ($action === 'chat_historial') {
            $sesion = trim((string)($_GET['sesion_id'] ?? ''));
            if ($sesion === '') {
                jsonOut(['ok' => true, 'mensajes' => []]);
            }
            $stmt = $pdo->prepare('SELECT id, remitente, nombre_usuario, categoria, mensaje, requiere_asesor, creado_en FROM chat_mensajes WHERE sesion_id = ? ORDER BY id ASC LIMIT 50');
            $stmt->execute([$sesion]);
            jsonOut(['ok' => true, 'mensajes' => $stmt->fetchAll()]);
        }

        jsonOut(['ok' => false, 'error' => 'Acción GET no reconocida'], 400);
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonOut(['ok' => false, 'error' => 'Método no permitido'], 405);
    }

    $input  = json_decode(file_get_contents('php://input') ?: '{}', true) ?? [];
    $action = (string)($input['action'] ?? '');

    if ($action === 'cotizar') {
        $tipoServicio = trim((string)($input['tipo_servicio'] ?? 'Transporte Ejecutivo'));
        $rutaId       = (int)($input['ruta_id'] ?? 0);
        $nombre       = trim((string)($input['cliente_nombre'] ?? ''));
        $correo       = trim((string)($input['cliente_correo'] ?? ''));
        $telefono     = trim((string)($input['cliente_telefono'] ?? ''));
        $fecha        = trim((string)($input['fecha_servicio'] ?? ''));
        $cantidad     = max(1, min(100, (int)($input['cantidad'] ?? 1)));
        $notas        = trim((string)($input['notas'] ?? ''));

        $serviciosValidos = ['Transporte Ejecutivo', 'Primera Clase', 'Paquetería y Logística', 'Renta de Unidades'];
        if (!in_array($tipoServicio, $serviciosValidos, true)) {
            jsonOut(['ok' => false, 'error' => 'Tipo de servicio no válido.'], 422);
        }
        if ($nombre === '' || !filter_var($correo, FILTER_VALIDATE_EMAIL) || $fecha === '') {
            jsonOut(['ok' => false, 'error' => 'Completa nombre, correo válido y fecha de servicio.'], 422);
        }

        $tarifasBase = [
            'Transporte Ejecutivo'   => 520.00,
            'Primera Clase'          => 780.00,
            'Paquetería y Logística' => 280.00,
            'Renta de Unidades'      => 9800.00,
        ];
        $unitPrice = $tarifasBase[$tipoServicio];
        $rutaLabel = 'Corredor Pacífico (Sinaloa - Nayarit - Jalisco)';
        $dbRutaId  = null;

        if ($rutaId > 0) {
            $stmt = $pdo->prepare('SELECT id, codigo, origen, destino, tarifa_mxn FROM rutas WHERE id = ? AND activa = 1');
            $stmt->execute([$rutaId]);
            $ruta = $stmt->fetch();
            if ($ruta) {
                $dbRutaId  = (int)$ruta['id'];
                $rutaLabel = "{$ruta['codigo']} ({$ruta['origen']} - {$ruta['destino']})";
                if (in_array($tipoServicio, ['Transporte Ejecutivo', 'Primera Clase'], true)) {
                    $unitPrice = (float)$ruta['tarifa_mxn'];
                    if ($tipoServicio === 'Primera Clase') {
                        $unitPrice = round($unitPrice * 1.15, 2);
                    }
                }
            }
        }

        $summary = calculateQuoteWithPython($unitPrice, $cantidad);
        $folio   = 'COT-' . date('Y') . '-' . random_int(10000, 99999);

        $ins = $pdo->prepare('
            INSERT INTO cotizaciones
            (folio, tipo_servicio, ruta_id, cliente_nombre, cliente_correo, cliente_telefono, fecha_servicio, cantidad, monto_estimado_mxn, notas, correo_enviado, estado)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, "pendiente")
        ');
        $ins->execute([
            $folio,
            $tipoServicio,
            $dbRutaId,
            $nombre,
            $correo,
            $telefono !== '' ? $telefono : null,
            $fecha,
            $cantidad,
            (float)$summary['total_mxn'],
            $notas !== '' ? $notas : null,
        ]);
        $cotId = (int)$pdo->lastInsertId();

        $mailer   = new SmtpMailer(loadMailConfig());
        $htmlBody = buildQuoteEmailHtml([
            'folio'          => $folio,
            'tipo_servicio'  => $tipoServicio,
            'cliente_nombre' => $nombre,
            'fecha_servicio' => $fecha,
            'cantidad'       => $cantidad,
        ], $summary, $rutaLabel);

        $mailResult = $mailer->sendHtml(
            $correo,
            $nombre,
            "Cotización {$folio} - Rutas del Pacífico",
            $htmlBody
        );

        if ($mailResult['sent']) {
            $upd = $pdo->prepare('UPDATE cotizaciones SET correo_enviado = 1, estado = "enviada" WHERE id = ?');
            $upd->execute([$cotId]);
        }

        jsonOut([
            'ok'             => true,
            'folio'          => $folio,
            'servicio'       => $tipoServicio,
            'ruta'           => $rutaLabel,
            'resumen'        => $summary,
            'correo_enviado' => $mailResult['sent'],
            'correo_detalle' => $mailResult['detail'],
        ]);
    }

    if ($action === 'contacto') {
        $nombre     = trim((string)($input['nombre'] ?? ''));
        $correo     = trim((string)($input['correo'] ?? ''));
        $telefono   = trim((string)($input['telefono'] ?? ''));
        $sucursalId = (int)($input['sucursal_id'] ?? 0);
        $mensaje    = trim((string)($input['mensaje'] ?? ''));

        if ($nombre === '' || !filter_var($correo, FILTER_VALIDATE_EMAIL) || $mensaje === '') {
            jsonOut(['ok' => false, 'error' => 'Nombre, correo válido y mensaje son obligatorios.'], 422);
        }

        $ins = $pdo->prepare('INSERT INTO contactos (nombre, correo, telefono, sucursal_id, mensaje) VALUES (?, ?, ?, ?, ?)');
        $ins->execute([
            $nombre,
            $correo,
            $telefono !== '' ? $telefono : null,
            $sucursalId > 0 ? $sucursalId : null,
            $mensaje,
        ]);

        jsonOut(['ok' => true, 'mensaje' => 'Tu mensaje quedó registrado en nuestra base de datos. Te responderemos a la brevedad.']);
    }

    if ($action === 'chat_enviar' || $action === 'chat') {
        $sesion  = trim((string)($input['sesion_id'] ?? ''));
        $usuario = trim((string)($input['nombre_usuario'] ?? 'Visitante'));
        $mensaje = trim((string)($input['mensaje'] ?? ''));

        if ($sesion === '') {
            $sesion = 'web-' . bin2hex(random_bytes(8));
        }
        if ($mensaje === '') {
            jsonOut(['ok' => false, 'error' => 'Escribe un mensaje antes de enviar.'], 422);
        }

        $bot = generateBotReply($mensaje, $pdo);

        $ins = $pdo->prepare('INSERT INTO chat_mensajes (sesion_id, remitente, nombre_usuario, categoria, mensaje, requiere_asesor) VALUES (?, ?, ?, ?, ?, ?)');
        $ins->execute([$sesion, 'cliente', $usuario ?: 'Visitante', $bot['categoria'], $mensaje, $bot['requiere_asesor']]);
        $ins->execute([$sesion, 'bot', 'Asistente Rutas del Pacífico', $bot['categoria'], $bot['respuesta'], $bot['requiere_asesor']]);

        // Sincronizar también en consultas_chat cuando requiere seguimiento humano
        if ($bot['requiere_asesor'] === 1) {
            try {
                $insLegacy = $pdo->prepare('INSERT INTO consultas_chat (nombre_usuario, tema, mensaje) VALUES (?, ?, ?)');
                $insLegacy->execute([$usuario ?: 'Visitante', $bot['categoria'], $mensaje]);
            } catch (Throwable $ignore) {
            }
        }

        jsonOut([
            'ok'              => true,
            'sesion_id'       => $sesion,
            'categoria'       => $bot['categoria'],
            'requiere_asesor' => (bool)$bot['requiere_asesor'],
            'respuesta'       => $bot['respuesta'],
        ]);
    }

    if ($action === 'reservar') {
        $rutaId    = (int)($input['ruta_id'] ?? 0);
        $nombre    = trim((string)($input['nombre'] ?? ''));
        $correo    = trim((string)($input['correo'] ?? ''));
        $fecha     = trim((string)($input['fecha'] ?? ''));
        $pasajeros = max(1, min(10, (int)($input['pasajeros'] ?? 1)));

        if ($rutaId <= 0 || $nombre === '' || !filter_var($correo, FILTER_VALIDATE_EMAIL) || $fecha === '') {
            jsonOut(['ok' => false, 'error' => 'Completa todos los campos correctamente.'], 422);
        }

        $stmt = $pdo->prepare('SELECT codigo, origen, destino, tarifa_mxn, asientos_disponibles FROM rutas WHERE id = ? AND activa = 1');
        $stmt->execute([$rutaId]);
        $ruta = $stmt->fetch();

        if (!$ruta || (int)$ruta['asientos_disponibles'] < $pasajeros) {
            jsonOut(['ok' => false, 'error' => 'No hay suficientes asientos disponibles en esta ruta.'], 409);
        }

        $folio = 'RP-' . date('Y') . '-' . random_int(10000, 99999);
        $total = (float)$ruta['tarifa_mxn'] * $pasajeros;

        $pdo->beginTransaction();
        $ins = $pdo->prepare('INSERT INTO reservaciones (folio, ruta_id, pasajero_nombre, pasajero_correo, fecha_viaje, pasajeros, total_mxn) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $ins->execute([$folio, $rutaId, $nombre, $correo, $fecha, $pasajeros, $total]);

        $upd = $pdo->prepare('UPDATE rutas SET asientos_disponibles = asientos_disponibles - ? WHERE id = ?');
        $upd->execute([$pasajeros, $rutaId]);
        $pdo->commit();

        jsonOut([
            'ok'    => true,
            'folio' => $folio,
            'ruta'  => "{$ruta['codigo']} ({$ruta['origen']} - {$ruta['destino']})",
            'total' => number_format($total, 2),
        ]);
    }

    jsonOut(['ok' => false, 'error' => 'Acción no reconocida'], 400);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    jsonOut(['ok' => false, 'error' => 'Error interno del servidor: ' . $e->getMessage()], 500);
}
