<?php
/*
 * Conexión SQLite para BRIMA López.
 * La base de datos se guarda en backend/brima_lopez.sqlite.
 * Requiere PHP con las extensiones PDO y PDO_SQLITE habilitadas.
 */
header_remove('X-Powered-By');
$dbFile = __DIR__ . '/brima_lopez.sqlite';

try {
    $conexion = new PDO('sqlite:' . $dbFile);
    $conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conexion->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $conexion->exec('PRAGMA foreign_keys = ON');
    $conexion->exec('PRAGMA busy_timeout = 5000');
} catch (PDOException $e) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    die(json_encode([
        'status' => 'error',
        'message' => 'No se pudo abrir SQLite. Verifica que PHP tenga habilitado pdo_sqlite y que backend permita escritura.'
    ], JSON_UNESCAPED_UNICODE));
}
?>
