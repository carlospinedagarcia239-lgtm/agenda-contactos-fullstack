
<?php

require_once __DIR__ . "/../config/cors.php";

header("Content-Type: application/json; charset=utf-8");

require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../config/auth.php";

// ==========================================
// RESPUESTA JSON
// ==========================================

function responderEliminar($codigo, $datos)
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
    responderEliminar(405, [
        "success" => false,
        "message" => "Método no permitido."
    ]);
}

// ==========================================
// RECIBIR JSON
// ==========================================

$datos = json_decode(file_get_contents("php://input"), true);

if (!is_array($datos)) {
    responderEliminar(400, [
        "success" => false,
        "message" => "Formato JSON inválido."
    ]);
}

// ==========================================
// VALIDAR ID
// ==========================================

$idContacto = filter_var(
    $datos["id"] ?? null,
    FILTER_VALIDATE_INT,
    ["options" => ["min_range" => 1]]
);

if ($idContacto === false || $idContacto === null) {
    responderEliminar(400, [
        "success" => false,
        "message" => "El ID del contacto no es válido."
    ]);
}

try {

    // ==========================================
    // AUTENTICACIÓN
    // ==========================================

    $usuario = obtenerUsuarioAutenticado($pdo);

    $usuarioId = (int) $usuario["id"];

    // ==========================================
    // BUSCAR CONTACTO DEL USUARIO
    // ==========================================

    $consulta = $pdo->prepare("
        SELECT id, foto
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

    if (!$contacto) {
        responderEliminar(404, [
            "success" => false,
            "message" => "Contacto no encontrado."
        ]);
    }

    // ==========================================
    // ELIMINAR REGISTRO DE MYSQL
    // ==========================================

    $eliminar = $pdo->prepare("
        DELETE FROM contactos
        WHERE id = :id
        AND usuario_id = :usuario_id
    ");

    $eliminar->execute([
        ":id" => $idContacto,
        ":usuario_id" => $usuarioId
    ]);

    if ($eliminar->rowCount() !== 1) {
        responderEliminar(500, [
            "success" => false,
            "message" => "No fue posible eliminar el contacto."
        ]);
    }

    // ==========================================
    // ELIMINAR FOTO FÍSICA
    // ==========================================

    if (!empty($contacto["foto"])) {

        $nombreArchivo = basename(
            (string) parse_url(
                $contacto["foto"],
                PHP_URL_PATH
            )
        );

        // Solo eliminar imágenes generadas
        // por nuestra aplicación
        if (
            preg_match(
                '/^[a-f0-9]{32}\.(jpg|png|webp)$/i',
                $nombreArchivo
            )
        ) {

            $rutaArchivo = __DIR__
                . "/../uploads/contactos/"
                . $nombreArchivo;

            if (is_file($rutaArchivo)) {
                if (!@unlink($rutaArchivo)) {
                    error_log(
                        "No se pudo eliminar la fotografía: "
                        . $nombreArchivo
                    );
                }
            }
        }
    }

    // ==========================================
    // RESPUESTA EXITOSA
    // ==========================================

    responderEliminar(200, [
        "success" => true,
        "message" => "Contacto eliminado correctamente."
    ]);

} catch (Throwable $e) {

    error_log("Error al eliminar contacto: " . $e->getMessage());

    responderEliminar(500, [
        "success" => false,
        "message" => "No fue posible eliminar el contacto."
    ]);
}
