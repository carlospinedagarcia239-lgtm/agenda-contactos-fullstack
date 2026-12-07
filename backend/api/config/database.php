<?php

$config = [
    "host" => getenv("DB_HOST") ?: "localhost",
    "port" => getenv("DB_PORT") ?: "3306",
    "database" => getenv("DB_NAME") ?: "agenda_contactos",
    "username" => getenv("DB_USER") ?: "agenda_app",
    "password" => getenv("DB_PASSWORD") ?: ""
];

// Configuración privada para desarrollo local.
if (getenv("DB_PASSWORD") === false) {
    $archivoLocal = __DIR__ . "/database.local.php";

    if (file_exists($archivoLocal)) {
        $local = require $archivoLocal;

        if (is_array($local)) {
            $config = array_merge($config, $local);
        }
    }
}

$dsn = "mysql:host={$config['host']};port={$config['port']};dbname={$config['database']};charset=utf8mb4";

try {
    $pdo = new PDO(
        $dsn,
        $config["username"],
        $config["password"],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );

} catch (PDOException $e) {

    error_log("Error de conexión a MySQL: " . $e->getMessage());

    http_response_code(500);
    header("Content-Type: application/json; charset=utf-8");

    echo json_encode([
        "success" => false,
        "message" => "No fue posible conectar con la base de datos."
    ]);

    exit;
}