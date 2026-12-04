<?php
declare(strict_types=1);

/**
 * Plantilla de configuración SMTP para Rutas del Pacífico.
 * Copia este archivo como html/config/mail.php (excluido por .gitignore)
 * o define las variables de entorno SMTP_HOST, SMTP_PORT, SMTP_USER y SMTP_PASS.
 */
return [
    'host'       => getenv('SMTP_HOST') ?: '<SMTP_HOST>',
    'port'       => (int)(getenv('SMTP_PORT') ?: 587), // <SMTP_PORT> (587 STARTTLS o 465 SSL)
    'encryption' => getenv('SMTP_ENCRYPTION') ?: 'tls', // 'tls' (587) o 'ssl' (465)
    'username'   => getenv('SMTP_USER') ?: '<SMTP_USER>',
    'password'   => getenv('SMTP_PASS') ?: '<SMTP_PASS>',
    'from_email' => getenv('SMTP_FROM') ?: '<SMTP_USER>',
    'from_name'  => 'Rutas del Pacífico | Cotizaciones',
];
