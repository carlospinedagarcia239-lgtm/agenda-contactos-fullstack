
<?php

require_once __DIR__ . "/../config/cors.php";

header("Content-Type: application/json; charset=utf-8");

require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../config/auth.php";

// Responder en formato JSON
function respuestaPerfil($codigo, $datos)
{
    http_response_code($codigo);

    echo json_encode(
        $datos,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );

    exit;
}

// Solo permitir GET
if ($_SERVER["REQUEST_METHOD"] !== "GET") {
    respuestaPerfil(405, [
        "success" => false,
        "message" => "Método no permitido."
    ]);
}

try {

    // Validar token e identificar al usuario
    $usuario = obtenerUsuarioAutenticado($pdo);

    // Devolver información del perfil
    respuestaPerfil(200, [
        "success" => true,
        "data" => [
            "id" => (int) $usuario["id"],
            "nombre_de_usuario" => $usuario["nombre_de_usuario"],
            "foto" => $usuario["foto"] ?? ""
        ]
    ]);

} catch (Throwable $e) {

    error_log("Error al consultar perfil: " . $e->getMessage());

    respuestaPerfil(500, [
        "success" => false,
        "message" => "No fue posible consultar el perfil."
    ]);
}
