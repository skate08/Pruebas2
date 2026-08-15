<?php
// includes/db.php - Conexión PDO reutilizable
// Lee configuración de variables de entorno (.env)

function env($key, $default = null) {
    $val = getenv($key);
    return $val === false ? $default : $val;
}

function connect_db() {
    static $pdo = null;
    if ($pdo) return $pdo;

    $driver = env('DB_DRIVER', 'mysql');
    $host = env('DB_HOST', '127.0.0.1');
    $port = env('DB_PORT', '3306');
    $db   = env('DB_DATABASE', 'quicksell');
    $user = env('DB_USERNAME', 'root');
    $pass = env('DB_PASSWORD', '');

    if ($driver === 'sqlite') {
        $dsn = "sqlite:{{path_to_sqlite}}"; // Update if using sqlite
    } else {
        $dsn = sprintf('%s:host=%s;port=%s;dbname=%s;charset=utf8mb4', $driver, $host, $port, $db);
    }

    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    try {
        $pdo = new PDO($dsn, $user, $pass, $options);
    } catch (PDOException $e) {
        // En producción no mostrar detalles
        error_log('DB connection error: ' . $e->getMessage());
        throw $e;
    }

    return $pdo;
}
