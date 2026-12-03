<?php
declare(strict_types=1);

function getDb(): PDO {
    $host = getenv('DB_HOST') ?: 'mysql';
    $db   = getenv('DB_NAME') ?: 'rutas_pacifico';
    $user = getenv('DB_USER') ?: 'debian';
    $pass = getenv('DB_PASS') ?: 'CAMBIAR_PASSWORD';

    $dsn = "mysql:host={$host};dbname={$db};charset=utf8mb4";
    return new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}
