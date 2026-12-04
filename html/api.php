<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Método no permitido']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true) ?? [];
$action = $input['action'] ?? '';

try {
    $pdo = getDb();

    if ($action === 'reservar') {
        $rutaId   = (int)($input['ruta_id'] ?? 0);
        $nombre   = trim((string)($input['nombre'] ?? ''));
        $correo   = trim((string)($input['correo'] ?? ''));
        $fecha    = trim((string)($input['fecha'] ?? ''));
        $pasajeros = max(1, min(10, (int)($input['pasajeros'] ?? 1)));

        if ($rutaId <= 0 || $nombre === '' || !filter_var($correo, FILTER_VALIDATE_EMAIL) || $fecha === '') {
            echo json_encode(['ok' => false, 'error' => 'Completa todos los campos correctamente.']);
            exit;
        }

        $stmt = $pdo->prepare('SELECT codigo, origen, destino, tarifa_mxn, asientos_disponibles FROM rutas WHERE id = ? AND activa = 1');
        $stmt->execute([$rutaId]);
        $ruta = $stmt->fetch();

        if (!$ruta || $ruta['asientos_disponibles'] < $pasajeros) {
            echo json_encode(['ok' => false, 'error' => 'No hay suficientes asientos disponibles en esta ruta.']);
            exit;
        }

        $folio = 'RP-' . date('Y') . '-' . random_int(10000, 99999);
        $total = (float)$ruta['tarifa_mxn'] * $pasajeros;

        $pdo->beginTransaction();
        $ins = $pdo->prepare('INSERT INTO reservaciones (folio, ruta_id, pasajero_nombre, pasajero_correo, fecha_viaje, pasajeros, total_mxn) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $ins->execute([$folio, $rutaId, $nombre, $correo, $fecha, $pasajeros, $total]);

        $upd = $pdo->prepare('UPDATE rutas SET asientos_disponibles = asientos_disponibles - ? WHERE id = ?');
        $upd->execute([$pasajeros, $rutaId]);
        $pdo->commit();

        echo json_encode([
            'ok' => true,
            'folio' => $folio,
            'ruta' => "{$ruta['codigo']} ({$ruta['origen']} → {$ruta['destino']})",
            'total' => number_format($total, 2)
        ]);
        exit;
    }

    if ($action === 'contacto') {
        $nombre  = trim((string)($input['nombre'] ?? ''));
        $correo  = trim((string)($input['correo'] ?? ''));
        $asunto  = trim((string)($input['asunto'] ?? ''));
        $mensaje = trim((string)($input['mensaje'] ?? ''));

        if ($nombre === '' || !filter_var($correo, FILTER_VALIDATE_EMAIL) || $mensaje === '') {
            echo json_encode(['ok' => false, 'error' => 'Nombre, correo válido y mensaje son obligatorios.']);
            exit;
        }

        $ins = $pdo->prepare('INSERT INTO contactos (nombre, correo, asunto, mensaje) VALUES (?, ?, ?, ?)');
        $ins->execute([$nombre, $correo, $asunto ?: 'Consulta general', $mensaje]);

        echo json_encode(['ok' => true, 'mensaje' => 'Mensaje registrado en la base de datos correctamente.']);
        exit;
    }

    if ($action === 'chat') {
        $usuario = trim((string)($input['nombre_usuario'] ?? ''));
        $tema    = trim((string)($input['tema'] ?? 'Consulta general'));
        $mensaje = trim((string)($input['mensaje'] ?? ''));

        if ($usuario === '' || $mensaje === '') {
            echo json_encode(['ok' => false, 'error' => 'Ingresa tu nombre y tu mensaje para iniciar el chat.']);
            exit;
        }

        $ins = $pdo->prepare('INSERT INTO consultas_chat (nombre_usuario, tema, mensaje) VALUES (?, ?, ?)');
        $ins->execute([$usuario, $tema ?: 'Consulta general', $mensaje]);

        echo json_encode([
            'ok' => true,
            'usuario' => $usuario,
            'tema' => $tema ?: 'Consulta general',
            'mensaje' => $mensaje,
            'respuesta' => "Gracias {$usuario}, tu consulta sobre \"{$tema}\" quedó guardada en MySQL. Un asesor de Rutas del Pacífico te responderá en breve."
        ]);
        exit;
    }

    echo json_encode(['ok' => false, 'error' => 'Acción no reconocida']);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Error interno del servidor']);
}
