-- Migración incremental v2 (Comercial) para Rutas del Pacífico
-- Segura para ejecutar sobre la BD existente sin borrar datos previos.

USE rutas_pacifico;

-- 1. Tabla de cotizaciones comerciales (con estado de envío SMTP)
CREATE TABLE IF NOT EXISTS cotizaciones (
  id INT NOT NULL AUTO_INCREMENT,
  folio VARCHAR(28) NOT NULL,
  tipo_servicio ENUM('Transporte Ejecutivo','Primera Clase','Paquetería y Logística','Renta de Unidades') NOT NULL,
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
  KEY idx_cotizacion_fecha (creado_en),
  CONSTRAINT fk_cotizacion_ruta FOREIGN KEY (ruta_id) REFERENCES rutas (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Tabla de historial de mensajes del chat en vivo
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
