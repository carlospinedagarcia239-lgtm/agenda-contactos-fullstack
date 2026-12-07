
<?php

require_once __DIR__ . "/../config/cors.php";

header("Content-Type: application/json; charset=utf-8");

require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../config/auth.php";

// ==========================================
// RESPUESTA JSON
// ==========================================

function responderDetalle($codigo, $datos)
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

if ($_SERVER["REQUEST_METHOD"] !== "GET") {
    responderDetalle(405, [
        "success" => false,
        "message" => "Método no permitido."
    ]);
}

// ==========================================
// VALIDAR ID DEL CONTACTO
// ==========================================

$idContacto = filter_var(
    $_GET["id"] ?? null,
    FILTER_VALIDATE_INT,
    ["options" => ["min_range" => 1]]
);

if ($idContacto === false || $idContacto === null) {
    responderDetalle(400, [
        "success" => false,
        "message" => "El ID del contacto no es válido."
    ]);
}

try {

    // ==========================================
    // VALIDAR TOKEN
    // ==========================================

    $usuario = obtenerUsuarioAutenticado($pdo);

    $usuarioId = (int) $usuario["id"];

    // ==========================================
    // CONSULTAR CONTACTO DEL USUARIO
    // ==========================================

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
        WHERE id = :id
        AND usuario_id = :usuario_id
        LIMIT 1
    ");

    $consulta->execute([
        ":id" => $idContacto,
        ":usuario_id" => $usuarioId
    ]);

    $contacto = $consulta->fetch(PDO::FETCH_ASSOC);

    // ==========================================
    // COMPROBAR EXISTENCIA Y PROPIEDAD
    // ==========================================

    if (!$contacto) {
        responderDetalle(404, [
            "success" => false,
            "message" => "Contacto no encontrado."
        ]);
    }

    // ==========================================
    // RESPUESTA EXITOSA
    // ==========================================

    responderDetalle(200, [
        "success" => true,
        "data" => $contacto
    ]);

} catch (Throwable $e) {

    error_log("Error al consultar contacto: " . $e->getMessage());

    responderDetalle(500, [
        "success" => false,
        "message" => "No fue posible consultar el contacto."
    ]);
}
