
<?php

function obtenerUsuarioAutenticado(PDO $pdo): array
{
    header("Content-Type: application/json; charset=utf-8");

    // Obtener encabezados HTTP
    $headers = [];

    if (function_exists("getallheaders")) {
        $headers = array_change_key_case(getallheaders(), CASE_LOWER);
    }

    $authorization =
        $headers["authorization"]
        ?? $_SERVER["HTTP_AUTHORIZATION"]
        ?? $_SERVER["REDIRECT_HTTP_AUTHORIZATION"]
        ?? "";

    // Comprobar formato Bearer
    if (!preg_match('/^Bearer\s+(\S+)$/i', trim($authorization), $coincidencias)) {
        http_response_code(401);

        echo json_encode([
            "success" => false,
            "message" => "Token de autenticación requerido."
        ]);

        exit;
    }

    $token = $coincidencias[1];

    // Buscar y validar token y expiración
    $consulta = $pdo->prepare("
        SELECT id, nombre_de_usuario, foto
        FROM usuarios
        WHERE token = :token
        AND token_expiracion > NOW()
        LIMIT 1
    ");

    $consulta->execute([
        ":token" => $token
    ]);

    $usuario = $consulta->fetch(PDO::FETCH_ASSOC);

    // Rechazar token inexistente o vencido
    if (!$usuario) {
        http_response_code(401);

        echo json_encode([
            "success" => false,
            "message" => "Token inválido o expirado."
        ]);

        exit;
    }

    return $usuario;
}
