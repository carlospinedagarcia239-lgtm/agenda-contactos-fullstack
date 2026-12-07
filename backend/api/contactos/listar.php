
<?php

require_once __DIR__ . "/../config/cors.php";

header("Content-Type: application/json; charset=utf-8");

require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../config/auth.php";

// Respuesta JSON
function responderListar($codigo, $datos)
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
    responderListar(405, [
        "success" => false,
        "message" => "Método no permitido."
    ]);
}

try {

    // Validar token e identificar usuario
    $usuario = obtenerUsuarioAutenticado($pdo);

    $usuarioId = (int) $usuario["id"];

    // Consultar únicamente los contactos del usuario
    $consulta = $pdo->prepare("
        SELECT
            id,
            nombre,
            apellido,
            telefono,
            email,
            direccion,
            notas,
            foto
        FROM contactos
        WHERE usuario_id = :usuario_id
        ORDER BY fecha_creacion DESC, id DESC
    ");

    $consulta->execute([
        ":usuario_id" => $usuarioId
    ]);

    $contactos = $consulta->fetchAll(PDO::FETCH_ASSOC);

    // Responder con el contrato JSON solicitado
    responderListar(200, [
        "success" => true,
        "data" => $contactos
    ]);

} catch (Throwable $e) {

    error_log("Error al listar contactos: " . $e->getMessage());

    responderListar(500, [
        "success" => false,
        "message" => "No fue posible listar los contactos."
    ]);
}
