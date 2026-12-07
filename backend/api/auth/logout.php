
<?php

require_once __DIR__ . "/../config/cors.php";

header("Content-Type: application/json; charset=utf-8");

require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../config/auth.php";

// ==========================================
// RESPUESTA JSON
// ==========================================

function responderLogout($codigo, $datos)
{
    http_response_code($codigo);

    echo json_encode(
        $datos,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );

    exit;
}

// ==========================================
// VALIDAR MÉTODO HTTP
// ==========================================

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    responderLogout(405, [
        "success" => false,
        "message" => "Método no permitido."
    ]);
}

try {

    // ==========================================
    // VALIDAR TOKEN E IDENTIFICAR USUARIO
    // ==========================================

    $usuario = obtenerUsuarioAutenticado($pdo);

    $idUsuario = (int) $usuario["id"];

    // ==========================================
    // INVALIDAR TOKEN EN MYSQL
    // ==========================================

    $consulta = $pdo->prepare("
        UPDATE usuarios
        SET token = NULL,
            token_expiracion = NULL
        WHERE id = :id
    ");

    $consulta->execute([
        ":id" => $idUsuario
    ]);

    // ==========================================
    // RESPUESTA EXITOSA
    // ==========================================

    responderLogout(200, [
        "success" => true,
        "message" => "Sesión cerrada correctamente."
    ]);

} catch (Throwable $e) {

    error_log("Error al cerrar sesión: " . $e->getMessage());

    responderLogout(500, [
        "success" => false,
        "message" => "No fue posible cerrar la sesión."
    ]);
}
