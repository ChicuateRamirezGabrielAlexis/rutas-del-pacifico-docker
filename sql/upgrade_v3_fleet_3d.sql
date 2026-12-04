-- Migración incremental v3: Catálogo real de flota con especificaciones técnicas y capacidad
USE rutas_pacifico;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO flota
  (codigo_unidad, modelo, tipo_servicio, capacidad_pasajeros, capacidad_carga_kg, motor, amenidades, imagen_url, gps_estado, ruta_actual, activo)
VALUES
  (
    'UNI-801',
    'Irizar i8 Integral Ejecutivo',
    'Transporte Ejecutivo',
    42,
    1800,
    'Scania Euro VI 450 HP',
    'Wi-Fi satelital, conectores USB-C, asientos ergonómicos 135°, climatización dual, sanitario y GPS 24/7',
    'https://images.unsplash.com/photo-1544620347-c4fd4a3d5957?auto=format&fit=crop&w=1200&q=85',
    'En ruta',
    'RP-101 · Mazatlán → Culiacán',
    1
  ),
  (
    'UNI-902',
    'Volvo 9800 DD Primera Clase',
    'Primera Clase',
    36,
    2200,
    'Volvo D13K 500 HP',
    'Cabina silenciosa 2+1, pantallas individuales HD, reposapiernas, cafetería a bordo y telemetría activa',
    'https://images.unsplash.com/photo-1570125909232-eb263c188f7e?auto=format&fit=crop&w=1200&q=85',
    'En ruta',
    'RP-105 · Mazatlán → Guadalajara',
    1
  ),
  (
    'CAR-405',
    'Freightliner Cascadia & Sprinter Logística',
    'Paquetería y Logística',
    2,
    14500,
    'Detroit DD15 475 HP',
    'Caja seca sellada, sensores térmicos, escaneo de guías por código QR y rastreo satelital continuo',
    'https://images.unsplash.com/photo-1601584115197-04ecc0da31d7?auto=format&fit=crop&w=1200&q=85',
    'En ruta',
    'Corredor Los Mochis → Guadalajara',
    1
  ),
  (
    'TUR-710',
    'Marcopolo Paradiso 1350 Charter',
    'Renta de Unidades',
    46,
    2600,
    'Mercedes-Benz OM 460 LA',
    'Micrófono para guía, doble pantalla panorámica, bodegas amplias, seguro de viajero y operador certificado',
    'https://images.unsplash.com/photo-1557223562-6c77ef16210f?auto=format&fit=crop&w=1200&q=85',
    'Disponible',
    'Base Mazatlán · Servicio Privado',
    1
  );
