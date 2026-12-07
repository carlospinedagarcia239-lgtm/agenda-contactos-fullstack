
<?php

require_once __DIR__ . "/../config/cors.php";

header("Content-Type: application/json; charset=utf-8");

require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../config/auth.php";

// ==========================================
// RESPUESTA JSON
// ==========================================

function responderActualizar($codigo, $datos)
{
    http_response_code($codigo);

    echo json_encode(
        $datos,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );

    exit;
}

// ==========================================
// VALIDAR MÉTODO
// ==========================================

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    responderActualizar(405, [
        "success" => false,
        "message" => "Método no permitido."
    ]);
}

$rutaNueva = null;

try {

    // ==========================================
    // AUTENTICACIÓN
    // ==========================================

    $usuario = obtenerUsuarioAutenticado($pdo);

    $usuarioId = (int) $usuario["id"];

    // ==========================================
    // VALIDAR ID
    // ==========================================

    $idContacto = filter_var(
        $_POST["id"] ?? null,
        FILTER_VALIDATE_INT,
        ["options" => ["min_range" => 1]]
    );

    if ($idContacto === false || $idContacto === null) {
        responderActualizar(400, [
            "success" => false,
            "message" => "El ID del contacto no es válido."
        ]);
    }

    // ==========================================
    // BUSCAR CONTACTO DEL USUARIO
    // ==========================================

    $consulta = $pdo->prepare("
        SELECT id, apellido, email, direccion, notas, foto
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
        responderActualizar(404, [
            "success" => false,
            "message" => "Contacto no encontrado."
        ]);
    }

    // ==========================================
    // RECIBIR DATOS OBLIGATORIOS
    // ==========================================

    $nombre = $_POST["nombre"] ?? null;
    $telefono = $_POST["telefono"] ?? null;

    if (!is_string($nombre) || !is_string($telefono)) {
        responderActualizar(400, [
            "success" => false,
            "message" => "El nombre y el teléfono son obligatorios."
        ]);
    }

    $nombre = trim(strip_tags($nombre));
    $telefono = trim($telefono);

    if ($nombre === "" || $telefono === "") {
        responderActualizar(400, [
            "success" => false,
            "message" => "El nombre y el teléfono son obligatorios."
        ]);
    }

    if (mb_strlen($nombre, "UTF-8") > 100) {
        responderActualizar(400, [
            "success" => false,
            "message" => "El nombre supera los 100 caracteres."
        ]);
    }

    if (
        mb_strlen($telefono, "UTF-8") > 20 ||
        !preg_match('/^[0-9+\-\s().]{7,20}$/', $telefono)
    ) {
        responderActualizar(400, [
            "success" => false,
            "message" => "El teléfono no es válido."
        ]);
    }

    // ==========================================
    // CONSERVAR CAMPOS OPCIONALES NO ENVIADOS
    // ==========================================

    $apellido = $contacto["apellido"];
    $email = $contacto["email"];
    $direccion = $contacto["direccion"];
    $notas = $contacto["notas"];

    if (array_key_exists("apellido", $_POST)) {
        if (!is_string($_POST["apellido"])) {
            responderActualizar(400, [
                "success" => false,
                "message" => "El apellido no es válido."
            ]);
        }

        $apellido = trim(strip_tags($_POST["apellido"]));
        $apellido = $apellido !== "" ? $apellido : null;

        if (
            $apellido !== null &&
            mb_strlen($apellido, "UTF-8") > 100
        ) {
            responderActualizar(400, [
                "success" => false,
                "message" => "El apellido supera los 100 caracteres."
            ]);
        }
    }

    if (array_key_exists("email", $_POST)) {
        if (!is_string($_POST["email"])) {
            responderActualizar(400, [
                "success" => false,
                "message" => "El correo no es válido."
            ]);
        }

        $email = trim($_POST["email"]);
        $email = $email !== "" ? $email : null;

        if (
            $email !== null &&
            (
                mb_strlen($email, "UTF-8") > 120 ||
                !filter_var($email, FILTER_VALIDATE_EMAIL)
            )
        ) {
            responderActualizar(400, [
                "success" => false,
                "message" => "El correo electrónico no es válido."
            ]);
        }
    }

    if (array_key_exists("direccion", $_POST)) {
        if (!is_string($_POST["direccion"])) {
            responderActualizar(400, [
                "success" => false,
                "message" => "La dirección no es válida."
            ]);
        }

        $direccion = trim(strip_tags($_POST["direccion"]));
        $direccion = $direccion !== "" ? $direccion : null;

        if (
            $direccion !== null &&
            mb_strlen($direccion, "UTF-8") > 255
        ) {
            responderActualizar(400, [
                "success" => false,
                "message" => "La dirección supera los 255 caracteres."
            ]);
        }
    }

    if (array_key_exists("notas", $_POST)) {
        if (!is_string($_POST["notas"])) {
            responderActualizar(400, [
                "success" => false,
                "message" => "Las notas no son válidas."
            ]);
        }

        $notas = trim(strip_tags($_POST["notas"]));
        $notas = $notas !== "" ? $notas : null;
    }

    // ==========================================
    // CONSERVAR FOTO ANTERIOR
    // ==========================================

    $foto = $contacto["foto"];

    // ==========================================
    // PROCESAR FOTO NUEVA SI SE ENVÍA
    // ==========================================

    if (
        isset($_FILES["foto"]) &&
        $_FILES["foto"]["error"] !== UPLOAD_ERR_NO_FILE
    ) {

        $archivo = $_FILES["foto"];

        if ($archivo["error"] !== UPLOAD_ERR_OK) {
            responderActualizar(400, [
                "success" => false,
                "message" => "Error al recibir la fotografía."
            ]);
        }

        if ($archivo["size"] > 5 * 1024 * 1024) {
            responderActualizar(400, [
                "success" => false,
                "message" => "La fotografía supera el límite de 5 MB."
            ]);
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($archivo["tmp_name"]);

        $formatos = [
            "image/jpeg" => "jpg",
            "image/png" => "png",
            "image/webp" => "webp"
        ];

        if (
            !isset($formatos[$mime]) ||
            getimagesize($archivo["tmp_name"]) === false
        ) {
            responderActualizar(400, [
                "success" => false,
                "message" => "Formato de imagen no permitido."
            ]);
        }

        $directorio = __DIR__ . "/../uploads/contactos/";

        if (!is_dir($directorio) || !is_writable($directorio)) {
            responderActualizar(500, [
                "success" => false,
                "message" => "El directorio de fotografías no está disponible."
            ]);
        }

        $host = $_SERVER["HTTP_HOST"] ?? "";

        if (!preg_match('/^[a-z0-9.-]+(?::[0-9]+)?$/i', $host)) {
            responderActualizar(500, [
                "success" => false,
                "message" => "No fue posible generar la URL de la fotografía."
            ]);
        }

        $protocolo = (
            !empty($_SERVER["HTTPS"]) &&
            $_SERVER["HTTPS"] !== "off"
        ) ? "https" : "http";

        $nombreArchivo = bin2hex(random_bytes(16))
            . "." . $formatos[$mime];

        $rutaNueva = $directorio . $nombreArchivo;

        if (!move_uploaded_file(
            $archivo["tmp_name"],
            $rutaNueva
        )) {
            $rutaNueva = null;

            responderActualizar(500, [
                "success" => false,
                "message" => "No fue posible guardar la fotografía."
            ]);
        }

        $rutaApi = rtrim(
            dirname(dirname($_SERVER["SCRIPT_NAME"])),
            "/"
        );

        $foto = $protocolo . "://"
            . $host
            . $rutaApi
            . "/uploads/contactos/"
            . rawurlencode($nombreArchivo);
    }

    // ==========================================
    // ACTUALIZAR EN MYSQL
    // ==========================================

    $pdo->beginTransaction();

    $actualizar = $pdo->prepare("
        UPDATE contactos
        SET nombre = :nombre,
            apellido = :apellido,
            telefono = :telefono,
            email = :email,
            direccion = :direccion,
            notas = :notas,
            foto = :foto
        WHERE id = :id
        AND usuario_id = :usuario_id
    ");

    $actualizar->execute([
        ":nombre" => $nombre,
        ":apellido" => $apellido,
        ":telefono" => $telefono,
        ":email" => $email,
        ":direccion" => $direccion,
        ":notas" => $notas,
        ":foto" => $foto,
        ":id" => $idContacto,
        ":usuario_id" => $usuarioId
    ]);

    $pdo->commit();

    // ==========================================
    // ELIMINAR FOTO ANTERIOR SI SE REEMPLAZÓ
    // ==========================================

    if (
        $rutaNueva !== null &&
        !empty($contacto["foto"])
    ) {

        $nombreAnterior = basename(
            (string) parse_url(
                $contacto["foto"],
                PHP_URL_PATH
            )
        );

        if (
            preg_match(
                '/^[a-f0-9]{32}\.(jpg|png|webp)$/i',
                $nombreAnterior
            )
        ) {

            $rutaAnterior = __DIR__
                . "/../uploads/contactos/"
                . $nombreAnterior;

            if (is_file($rutaAnterior)) {
                @unlink($rutaAnterior);
            }
        }
    }

    $rutaNueva = null;

    responderActualizar(200, [
        "success" => true,
        "message" => "Contacto actualizado correctamente."
    ]);

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    if ($rutaNueva !== null && is_file($rutaNueva)) {
        unlink($rutaNueva);
    }

    error_log("Error al actualizar contacto: " . $e->getMessage());

    responderActualizar(500, [
        "success" => false,
        "message" => "No fue posible actualizar el contacto."
    ]);
}
