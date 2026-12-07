
<?php

require_once __DIR__ . "/../config/cors.php";

header("Content-Type: application/json; charset=utf-8");

require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../config/auth.php";

// ==========================================
// RESPUESTA JSON
// ==========================================

function responderEditar($codigo, $datos)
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
    responderEditar(405, [
        "success" => false,
        "message" => "Método no permitido."
    ]);
}

$rutaNueva = null;

try {

    // ==========================================
    // VALIDAR TOKEN Y OBTENER USUARIO
    // ==========================================

    $usuario = obtenerUsuarioAutenticado($pdo);

    $idUsuario = (int) $usuario["id"];
    $fotoActual = $usuario["foto"] ?? null;

    // ==========================================
    // RECIBIR DATOS
    // ==========================================

    $nombreUsuario = $_POST["nombre_de_usuario"] ?? "";
    $password = $_POST["password"] ?? "";

    if (
        !is_string($nombreUsuario) ||
        !is_string($password)
    ) {
        responderEditar(400, [
            "success" => false,
            "message" => "Los datos enviados no son válidos."
        ]);
    }

    $nombreUsuario = trim($nombreUsuario);

    // Validar nombre obligatorio
    if ($nombreUsuario === "") {
        responderEditar(400, [
            "success" => false,
            "message" => "El nombre de usuario es obligatorio."
        ]);
    }

    if (mb_strlen($nombreUsuario, "UTF-8") > 50) {
        responderEditar(400, [
            "success" => false,
            "message" => "El nombre de usuario no puede superar 50 caracteres."
        ]);
    }

    // ==========================================
    // COMPROBAR QUE EL NOMBRE NO ESTÉ OCUPADO
    // ==========================================

    $consulta = $pdo->prepare("
        SELECT id
        FROM usuarios
        WHERE nombre_de_usuario = :nombre
        AND id <> :id
        LIMIT 1
    ");

    $consulta->execute([
        ":nombre" => $nombreUsuario,
        ":id" => $idUsuario
    ]);

    if ($consulta->fetch()) {
        responderEditar(409, [
            "success" => false,
            "message" => "El nombre de usuario ya está en uso."
        ]);
    }

    // ==========================================
    // CONSERVAR FOTOGRAFÍA ANTERIOR
    // ==========================================

    $fotoNueva = $fotoActual;

    // ==========================================
    // PROCESAR FOTOGRAFÍA OPCIONAL
    // ==========================================

    if (
        isset($_FILES["foto"]) &&
        $_FILES["foto"]["error"] !== UPLOAD_ERR_NO_FILE
    ) {

        $archivo = $_FILES["foto"];

        if ($archivo["error"] !== UPLOAD_ERR_OK) {
            responderEditar(400, [
                "success" => false,
                "message" => "Error al recibir la fotografía."
            ]);
        }

        if ($archivo["size"] > 5 * 1024 * 1024) {
            responderEditar(400, [
                "success" => false,
                "message" => "La fotografía supera el límite de 5 MB."
            ]);
        }

        // Validar MIME real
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
            responderEditar(400, [
                "success" => false,
                "message" => "Formato de imagen no permitido."
            ]);
        }

        // Directorio de fotografías
        $directorio = __DIR__ . "/../uploads/usuarios/";

        if (!is_dir($directorio)) {
            if (!mkdir($directorio, 0755, true)) {
                responderEditar(500, [
                    "success" => false,
                    "message" => "No se pudo preparar el directorio de imágenes."
                ]);
            }
        }

        if (!is_writable($directorio)) {
            responderEditar(500, [
                "success" => false,
                "message" => "El directorio de imágenes no tiene permisos de escritura."
            ]);
        }

        // Validar dominio para construir URL pública
        $host = $_SERVER["HTTP_HOST"] ?? "";

        if (!preg_match('/^[a-z0-9.-]+(?::[0-9]+)?$/i', $host)) {
            responderEditar(500, [
                "success" => false,
                "message" => "No fue posible generar la URL de la fotografía."
            ]);
        }

        $protocolo = (
            !empty($_SERVER["HTTPS"]) &&
            $_SERVER["HTTPS"] !== "off"
        ) ? "https" : "http";

        $scriptName = str_replace(
            "\\",
            "/",
            $_SERVER["SCRIPT_NAME"] ?? "/api/auth/editar.php"
        );

        $rutaApi = rtrim(dirname(dirname($scriptName)), "/");

        // Nombre aleatorio para evitar duplicados
        $nombreArchivo = bin2hex(random_bytes(16))
            . "." . $formatos[$mime];

        $rutaNueva = $directorio . $nombreArchivo;

        if (!move_uploaded_file(
            $archivo["tmp_name"],
            $rutaNueva
        )) {
            $rutaNueva = null;

            responderEditar(500, [
                "success" => false,
                "message" => "No fue posible guardar la fotografía."
            ]);
        }

        // URL pública completa
        $fotoNueva = $protocolo . "://"
            . $host
            . $rutaApi
            . "/uploads/usuarios/"
            . rawurlencode($nombreArchivo);
    }

    // ==========================================
    // PREPARAR ACTUALIZACIÓN
    // ==========================================

    if ($password !== "") {

        // Si se proporciona contraseña, protegerla
        $passwordHash = password_hash(
            $password,
            PASSWORD_DEFAULT
        );

        $actualizar = $pdo->prepare("
            UPDATE usuarios
            SET nombre_de_usuario = :nombre,
                password = :password,
                foto = :foto
            WHERE id = :id
        ");

        $actualizar->execute([
            ":nombre" => $nombreUsuario,
            ":password" => $passwordHash,
            ":foto" => $fotoNueva,
            ":id" => $idUsuario
        ]);

    } else {

        // Si no se proporciona contraseña,
        // conservar la contraseña anterior

        $actualizar = $pdo->prepare("
            UPDATE usuarios
            SET nombre_de_usuario = :nombre,
                foto = :foto
            WHERE id = :id
        ");

        $actualizar->execute([
            ":nombre" => $nombreUsuario,
            ":foto" => $fotoNueva,
            ":id" => $idUsuario
        ]);
    }

    // ==========================================
    // ELIMINAR FOTOGRAFÍA ANTERIOR
    // SI SE HA SUBIDO UNA NUEVA
    // ==========================================

    if ($rutaNueva !== null && !empty($fotoActual)) {

        $nombreAnterior = basename(
            (string) parse_url($fotoActual, PHP_URL_PATH)
        );

        // Solo borrar archivos creados por nuestra aplicación
        if (
            preg_match(
                '/^[a-f0-9]{32}\.(jpg|png|webp)$/i',
                $nombreAnterior
            )
        ) {
            $rutaAnterior = $directorio . $nombreAnterior;

            if (is_file($rutaAnterior)) {
                @unlink($rutaAnterior);
            }
        }
    }

    $rutaNueva = null;

    responderEditar(200, [
        "success" => true,
        "message" => "Perfil actualizado correctamente."
    ]);

} catch (PDOException $e) {

    // Eliminar nueva fotografía si la operación falla
    if ($rutaNueva !== null && is_file($rutaNueva)) {
        unlink($rutaNueva);
    }

    error_log("Error al editar perfil: " . $e->getMessage());

    if ($e->getCode() === "23000") {
        responderEditar(409, [
            "success" => false,
            "message" => "El nombre de usuario ya está en uso."
        ]);
    }

    responderEditar(500, [
        "success" => false,
        "message" => "No fue posible actualizar el perfil."
    ]);

} catch (Throwable $e) {

    if ($rutaNueva !== null && is_file($rutaNueva)) {
        unlink($rutaNueva);
    }

    error_log("Error al editar perfil: " . $e->getMessage());

    responderEditar(500, [
        "success" => false,
        "message" => "Error interno al actualizar el perfil."
    ]);
}
